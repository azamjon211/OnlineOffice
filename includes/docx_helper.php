<?php
// OOXML (.docx) ↔ HTML conversion helpers — shared across file_editor.php and documents/edit.php

if (!defined('W_NS')) define('W_NS', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

// ─── DOCX → HTML ─────────────────────────────────────────────────────────────

function docx_read_xml(string $path): ?string {
    if (!class_exists('ZipArchive')) return null;
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) return null;
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    return $xml !== false ? $xml : null;
}

function docx_to_html(string $filePath): array {
    $xml = docx_read_xml($filePath);
    if ($xml === null) return ['html' => '', 'error' => 'Faylni ochib bo\'lmadi'];

    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    if (!$dom->loadXML($xml)) {
        libxml_clear_errors();
        return ['html' => '', 'error' => 'XML parse xatosi'];
    }
    libxml_clear_errors();

    $body = $dom->getElementsByTagNameNS(W_NS, 'body')->item(0);
    if (!$body) return ['html' => '', 'error' => 'w:body topilmadi'];

    $html = '';
    foreach ($body->childNodes as $node) {
        if (!($node instanceof DOMElement)) continue;
        if ($node->localName === 'p')   $html .= _ooxml_p($node);
        elseif ($node->localName === 'tbl') $html .= _ooxml_tbl($node);
    }

    return ['html' => ($html ?: '<p></p>'), 'error' => null];
}

function _ooxml_p(DOMElement $p): string {
    $align = ''; $styleId = '';
    foreach ($p->childNodes as $c) {
        if (!($c instanceof DOMElement) || $c->localName !== 'pPr') continue;
        $jc = $c->getElementsByTagNameNS(W_NS, 'jc')->item(0);
        if ($jc) {
            $v = $jc->getAttributeNS(W_NS, 'val');
            if ($v === 'center') $align = 'center';
            elseif ($v === 'right') $align = 'right';
            elseif ($v === 'both')  $align = 'justify';
        }
        $ps = $c->getElementsByTagNameNS(W_NS, 'pStyle')->item(0);
        if ($ps) $styleId = $ps->getAttributeNS(W_NS, 'val');
        break;
    }
    $inner = '';
    foreach ($p->childNodes as $c) {
        if (!($c instanceof DOMElement)) continue;
        if ($c->localName === 'r') $inner .= _ooxml_run($c);
        elseif ($c->localName === 'hyperlink') {
            foreach ($c->childNodes as $hc) {
                if ($hc instanceof DOMElement && $hc->localName === 'r') $inner .= _ooxml_run($hc);
            }
        }
    }
    $sa = $align ? " style=\"text-align:{$align}\"" : '';
    if (preg_match('/^Heading(\d)/i', $styleId, $m)) return "<h{$m[1]}{$sa}>{$inner}</h{$m[1]}>\n";
    if (preg_match('/^Title/i', $styleId))            return "<h1{$sa}>{$inner}</h1>\n";
    return "<p{$sa}>{$inner}</p>\n";
}

function _ooxml_run(DOMElement $r): string {
    $bold = $italic = $under = false; $text = '';
    foreach ($r->childNodes as $c) {
        if (!($c instanceof DOMElement)) continue;
        if ($c->localName === 'rPr') {
            $bold   = $c->getElementsByTagNameNS(W_NS, 'b')->length > 0;
            $italic = $c->getElementsByTagNameNS(W_NS, 'i')->length > 0;
            $u = $c->getElementsByTagNameNS(W_NS, 'u')->item(0);
            if ($u) $under = ($u->getAttributeNS(W_NS, 'val') !== 'none');
        } elseif ($c->localName === 't') {
            $text .= $c->textContent;
        } elseif ($c->localName === 'br') {
            $text .= "\n";
        }
    }
    if ($text === '') return '';
    $result = '';
    foreach (explode("\n", $text) as $i => $part) {
        if ($i > 0) $result .= '<br>';
        $s = htmlspecialchars($part, ENT_QUOTES, 'UTF-8');
        if ($under)  $s = "<u>{$s}</u>";
        if ($italic) $s = "<em>{$s}</em>";
        if ($bold)   $s = "<strong>{$s}</strong>";
        $result .= $s;
    }
    return $result;
}

function _ooxml_tbl(DOMElement $tbl): string {
    $html = '<table style="border-collapse:collapse;width:100%"><tbody>';
    foreach ($tbl->childNodes as $row) {
        if (!($row instanceof DOMElement) || $row->localName !== 'tr') continue;
        $html .= '<tr>';
        foreach ($row->childNodes as $tc) {
            if (!($tc instanceof DOMElement) || $tc->localName !== 'tc') continue;
            $cell = '';
            foreach ($tc->childNodes as $cp) {
                if ($cp instanceof DOMElement && $cp->localName === 'p') {
                    foreach ($cp->childNodes as $r) {
                        if ($r instanceof DOMElement && $r->localName === 'r') $cell .= _ooxml_run($r);
                    }
                }
            }
            $html .= '<td style="border:1px solid #d1d5db;padding:6px 10px">' . ($cell ?: '&nbsp;') . '</td>';
        }
        $html .= '</tr>';
    }
    return $html . '</tbody></table>';
}

// ─── HTML → OOXML body XML (for saving back) ─────────────────────────────────

function _x(string $s): string {
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s);
    return htmlspecialchars($s, ENT_XML1, 'UTF-8');
}

function _rpr(bool $b, bool $i, bool $u): string {
    $x = ($b ? '<w:b/>' : '') . ($i ? '<w:i/>' : '') . ($u ? '<w:u w:val="single"/>' : '');
    return $x ? "<w:rPr>{$x}</w:rPr>" : '';
}

function _inline(DOMNode $n, bool $b = false, bool $i = false, bool $u = false): string {
    $out = '';
    foreach ($n->childNodes as $c) {
        if ($c->nodeType === XML_TEXT_NODE) {
            $t = $c->textContent;
            if ($t === '') continue;
            $out .= '<w:r>' . _rpr($b, $i, $u) . '<w:t xml:space="preserve">' . _x($t) . '</w:t></w:r>';
        } elseif ($c instanceof DOMElement) {
            switch ($c->nodeName) {
                case 'strong': case 'b':  $out .= _inline($c, true, $i, $u); break;
                case 'em':    case 'i':   $out .= _inline($c, $b, true, $u); break;
                case 'u':                  $out .= _inline($c, $b, $i, true); break;
                case 'br':                 $out .= '<w:r><w:br/></w:r>';      break;
                default:                   $out .= _inline($c, $b, $i, $u);   break;
            }
        }
    }
    return $out;
}

function _palign(DOMElement $el): string {
    $s = $el->getAttribute('style'); $c = $el->getAttribute('class');
    if (str_contains($s, ':center')  || str_contains($c, 'ql-align-center'))  return 'center';
    if (str_contains($s, ':right')   || str_contains($c, 'ql-align-right'))   return 'right';
    if (str_contains($s, ':justify') || str_contains($c, 'ql-align-justify')) return 'both';
    return '';
}

function _block(DOMElement $el): string {
    switch ($el->nodeName) {
        case 'p': {
            $al  = _palign($el);
            $pPr = $al ? "<w:pPr><w:jc w:val=\"{$al}\"/></w:pPr>" : '';
            $r   = _inline($el);
            return '<w:p>' . $pPr . ($r ?: '<w:r><w:t/></w:r>') . '</w:p>';
        }
        case 'h1': case 'h2': case 'h3': case 'h4': {
            $lvl = (int)$el->nodeName[1];
            $r   = _inline($el, true);
            return '<w:p><w:pPr><w:pStyle w:val="Heading' . $lvl . '"/></w:pPr>' . ($r ?: '<w:r><w:t/></w:r>') . '</w:p>';
        }
        case 'ul': case 'ol': {
            $out = '';
            foreach ($el->childNodes as $li) {
                if (!($li instanceof DOMElement) || $li->nodeName !== 'li') continue;
                $r = _inline($li);
                $out .= '<w:p><w:pPr><w:pStyle w:val="ListParagraph"/></w:pPr>' . ($r ?: '<w:r><w:t/></w:r>') . '</w:p>';
            }
            return $out;
        }
        case 'table': {
            $xml = '<w:tbl><w:tblPr><w:tblStyle w:val="TableGrid"/><w:tblW w:w="0" w:type="auto"/></w:tblPr><w:tblGrid/>';
            foreach ($el->getElementsByTagName('tr') as $row) {
                if (!($row instanceof DOMElement)) continue;
                $xml .= '<w:tr>';
                foreach ($row->childNodes as $tc) {
                    if (!($tc instanceof DOMElement) || !in_array($tc->nodeName, ['td','th'])) continue;
                    $r = _inline($tc);
                    $xml .= '<w:tc><w:tcPr/><w:p>' . ($r ?: '<w:r><w:t/></w:r>') . '</w:p></w:tc>';
                }
                $xml .= '</w:tr>';
            }
            return $xml . '</w:tbl>';
        }
        case 'blockquote': {
            $r = _inline($el);
            return '<w:p><w:pPr><w:ind w:left="720"/></w:pPr>' . ($r ?: '<w:r><w:t/></w:r>') . '</w:p>';
        }
        default: return '';
    }
}

function html_to_body_xml(string $html): string {
    libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>');
    libxml_clear_errors();
    $bodyNode = $dom->getElementsByTagName('body')->item(0);
    $out = '';
    if ($bodyNode) {
        foreach ($bodyNode->childNodes as $n) {
            if ($n instanceof DOMElement) $out .= _block($n);
        }
    }
    return $out ?: '<w:p><w:r><w:t/></w:r></w:p>';
}

function docx_save(string $path, string $newBodyXml): array {
    $backup = $path . '.bak';
    @copy($path, $backup);

    $zip = new ZipArchive();
    if ($zip->open($path) !== true) return ['ok' => false, 'msg' => 'Faylni ochib bo\'lmadi'];

    $origXml = $zip->getFromName('word/document.xml');
    if ($origXml === false) { $zip->close(); return ['ok' => false, 'msg' => 'word/document.xml topilmadi']; }

    libxml_use_internal_errors(true);
    $origDom = new DOMDocument();
    if (!$origDom->loadXML($origXml)) {
        $zip->close(); libxml_clear_errors();
        return ['ok' => false, 'msg' => 'Original XML parse xatosi'];
    }
    libxml_clear_errors();

    $body = $origDom->getElementsByTagNameNS(W_NS, 'body')->item(0);
    if (!$body) { $zip->close(); return ['ok' => false, 'msg' => 'w:body topilmadi']; }

    $sectPr = null;
    foreach ($body->childNodes as $child) {
        if ($child instanceof DOMElement && $child->localName === 'sectPr') {
            $sectPr = $child->cloneNode(true);
        }
    }
    while ($body->firstChild) $body->removeChild($body->firstChild);

    libxml_use_internal_errors(true);
    $newDom = new DOMDocument();
    $newDom->loadXML('<?xml version="1.0" encoding="UTF-8"?><w:body xmlns:w="' . W_NS . '">' . $newBodyXml . '</w:body>');
    libxml_clear_errors();

    foreach ($newDom->documentElement->childNodes as $child) {
        $body->appendChild($origDom->importNode($child, true));
    }
    if ($sectPr) $body->appendChild($origDom->importNode($sectPr, true));
    else          $body->appendChild($origDom->createElementNS(W_NS, 'w:sectPr'));

    $ok = $zip->addFromString('word/document.xml', $origDom->saveXML());
    $zip->close();

    if ($ok) { @unlink($backup); return ['ok' => true, 'msg' => '']; }
    @copy($backup, $path); @unlink($backup);
    return ['ok' => false, 'msg' => 'ZIP ga yozishda xatolik'];
}
