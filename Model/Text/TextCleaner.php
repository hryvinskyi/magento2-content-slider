<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Text;

use Hryvinskyi\ContentSliderApi\Api\AddressRuleInterface;
use Hryvinskyi\ContentSliderApi\Api\TextCleanerInterface;
use Magento\Framework\DomDocument\DomDocumentFactory;

/**
 * Reads a text as HTML and writes only what is allowed of it
 *
 * The result is put together from the names on the lists below, and never taken over from what was given, so what a
 * parser and a browser may read in two ways does not get through.
 */
class TextCleaner implements TextCleanerInterface
{
    /**
     * Something a browser could take for a tag, a comment or a declaration
     */
    private const MARKUP = '~<[a-z/!?]~i';
    private const CONTROLS = '~[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+~';
    private const UTF8 = '<?xml encoding="UTF-8">';
    private const PARSE = LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT;

    private const KEPT = [
        'a', 'b', 'strong', 'i', 'em', 'u', 's', 'small', 'sub', 'sup', 'mark', 'span', 'code', 'br', 'p', 'ul', 'ol',
        'li', 'blockquote', 'h2', 'h3', 'h4', 'h5', 'h6',
    ];

    /**
     * Elements that go with everything in them; the words of any other one stay
     */
    private const DROPPED = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'noframes', 'object', 'embed', 'applet', 'param', 'svg',
        'math', 'template', 'noscript', 'noembed', 'title', 'head', 'textarea', 'select', 'option', 'button', 'input',
        'xmp', 'plaintext', 'listing', 'audio', 'video', 'canvas', 'map', 'slot', 'portal',
    ];

    /**
     * Elements whose words do not run into those of their neighbours
     */
    private const APART = [
        'address', 'article', 'aside', 'blockquote', 'br', 'dd', 'div', 'dl', 'dt', 'figcaption', 'figure', 'footer',
        'form', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'li', 'main', 'nav', 'ol', 'p', 'pre', 'section',
        'table', 'td', 'th', 'tr', 'ul',
    ];
    private const ESCAPED = ['&' => '&amp;', '<' => '&lt;', '>' => '&gt;'];
    private const WITHOUT_END = ['br'];
    private const ATTRIBUTES = ['class', 'dir', 'lang', 'title'];

    /**
     * @param DomDocumentFactory $documents
     * @param AddressRuleInterface $addresses
     */
    public function __construct(
        private readonly DomDocumentFactory $documents,
        private readonly AddressRuleInterface $addresses
    ) {
    }

    /**
     * @inheritDoc
     */
    public function clean(string $html): string
    {
        return $this->write($html, self::KEPT);
    }

    /**
     * @inheritDoc
     */
    public function withoutMarkup(string $html): string
    {
        $words = $this->write($html, []);

        return $words === $html ? $html : trim((string) preg_replace('~\s+~u', ' ', $words));
    }

    /**
     * Write a text with only some elements
     *
     * @param string $html
     * @param list<string> $kept
     * @return string
     */
    private function write(string $html, array $kept): string
    {
        $text = (string) preg_replace(self::CONTROLS, '', $html);
        if (preg_match(self::MARKUP, $text) !== 1) {
            return $text;
        }
        $document = $this->documents->create();
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML(self::UTF8 . '<body>' . $text, self::PARSE);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $body = $document->getElementsByTagName('body')->item(0);

        return $body === null ? '' : $this->inside($body, $kept);
    }

    /**
     * Write what is in an element
     *
     * @param \DOMNode $parent
     * @param list<string> $kept
     * @return string
     */
    private function inside(\DOMNode $parent, array $kept): string
    {
        $html = '';
        foreach ($parent->childNodes as $node) {
            if ($node instanceof \DOMElement) {
                $html .= $this->element($node, $kept);
                continue;
            }
            $html .= $node instanceof \DOMText ? strtr($node->data, self::ESCAPED) : '';
        }

        return $html;
    }

    /**
     * Write an element
     *
     * @param \DOMElement $element
     * @param list<string> $kept
     * @return string
     */
    private function element(\DOMElement $element, array $kept): string
    {
        $name = strtolower($element->nodeName);
        if (in_array($name, self::DROPPED, true)) {
            return '';
        }
        $inside = $this->inside($element, $kept);
        if (!in_array($name, $kept, true)) {
            return $inside . (in_array($name, self::APART, true) ? ' ' : '');
        }
        $tag = '<' . $name . $this->attributes($element, $name) . '>';

        return in_array($name, self::WITHOUT_END, true) ? $tag : $tag . $inside . '</' . $name . '>';
    }

    /**
     * Write the attributes that are allowed
     *
     * @param \DOMElement $element
     * @param string $name
     * @return string
     */
    private function attributes(\DOMElement $element, string $name): string
    {
        $values = [];
        if ($name === 'a') {
            $address = $element->getAttribute('href');
            $values['href'] = $this->addresses->isAllowed($address) ? $address : '';
            $values['target'] = $element->getAttribute('target') === '_blank' ? '_blank' : '';
        }
        foreach (self::ATTRIBUTES as $attribute) {
            $values[$attribute] = $element->getAttribute($attribute);
        }
        $html = '';
        foreach (array_filter($values, static fn (string $value): bool => $value !== '') as $attribute => $value) {
            $html .= sprintf(' %s="%s"', $attribute, strtr($value, self::ESCAPED + ['"' => '&quot;']));
        }

        return $html;
    }
}
