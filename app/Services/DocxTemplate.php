<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Mengisi kode isian {{kode}} pada file Word (.docx).
 *
 * Word sering memecah satu kode isian ke beberapa "run" (misalnya karena
 * perubahan format atau koreksi ejaan). Kelas ini menyatukan kembali kode
 * yang terpecah di dalam satu paragraf sebelum mengisinya.
 */
class DocxTemplate
{
    public const PATTERN = '/\{\{\s*([A-Za-z0-9_]+)\s*\}\}/';

    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /** @var array<string, string> isi XML per bagian dokumen */
    private array $parts = [];

    public function __construct(private string $path)
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File Word tidak dapat dibuka.');
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#^word/(document|header\d*|footer\d*)\.xml$#', $name)) {
                $this->parts[$name] = $zip->getFromIndex($i);
            }
        }

        if ($zip->locateName('word/vbaProject.bin') !== false) {
            $zip->close();
            throw new RuntimeException('File Word berisi makro dan tidak diizinkan.');
        }

        $zip->close();

        if (! isset($this->parts['word/document.xml'])) {
            throw new RuntimeException('File bukan dokumen Word (.docx) yang valid.');
        }

        foreach ($this->parts as $name => $xml) {
            $this->parts[$name] = $this->normalize($xml);
        }
    }

    /** @return array<int, string> daftar kode isian unik di dokumen */
    public function placeholders(): array
    {
        $found = [];
        foreach ($this->parts as $xml) {
            $text = $this->plainText($xml);
            preg_match_all(self::PATTERN, $text, $m);
            $found = array_merge($found, $m[1]);
        }

        return array_values(array_unique($found));
    }

    /** Isi kode isian lalu simpan ke $target. */
    public function fill(array $values, string $target): void
    {
        if (! copy($this->path, $target)) {
            throw new RuntimeException('Gagal menyalin template.');
        }

        $zip = new ZipArchive;
        $zip->open($target);

        foreach ($this->parts as $name => $xml) {
            $zip->addFromString($name, $this->replace($xml, $values));
        }

        $zip->close();
    }

    /** @return array<int, array<string, mixed>> struktur paragraf & tabel untuk pratinjau HTML */
    public function previewBlocks(): array
    {
        [, $xpath] = $this->load($this->parts['word/document.xml']);
        $blocks = [];

        foreach ($xpath->query('/w:document/w:body/*') as $node) {
            if ($node->localName === 'p') {
                $blocks[] = $this->extractParagraph($xpath, $node);
            } elseif ($node->localName === 'tbl') {
                $rows = [];
                foreach ($xpath->query('./w:tr', $node) as $tr) {
                    $cells = [];
                    foreach ($xpath->query('./w:tc', $tr) as $tc) {
                        $paras = [];
                        foreach ($xpath->query('./w:p', $tc) as $p) {
                            $paras[] = $this->extractParagraph($xpath, $p);
                        }
                        $cells[] = $paras;
                    }
                    $rows[] = $cells;
                }
                $blocks[] = ['type' => 'table', 'rows' => $rows];
            }
        }

        return $blocks;
    }

    private function extractParagraph(DOMXPath $xpath, \DOMNode $p): array
    {
        $jc = $xpath->query('./w:pPr/w:jc/@w:val', $p)->item(0)?->nodeValue;
        $align = match ($jc) {
            'center' => 'center',
            'right' => 'right',
            'both', 'distribute' => 'justify',
            default => 'left',
        };
        $border = $xpath->query('./w:pPr/w:pBdr/w:bottom', $p)->length > 0;

        $runs = [];
        foreach ($xpath->query('.//w:r', $p) as $r) {
            $text = '';
            foreach ($r->childNodes as $child) {
                if ($child->localName === 't') {
                    $text .= $child->textContent;
                } elseif ($child->localName === 'tab') {
                    $text .= '    ';
                } elseif ($child->localName === 'br') {
                    $text .= "\n";
                }
            }
            if ($text === '') {
                continue;
            }
            $bNode = $xpath->query('./w:rPr/w:b', $r)->item(0);
            $bold = $bNode && ! in_array($bNode->getAttributeNS(self::W_NS, 'val'), ['0', 'false'], true);
            $uNode = $xpath->query('./w:rPr/w:u', $r)->item(0);
            $underline = $uNode && $uNode->getAttributeNS(self::W_NS, 'val') !== 'none';

            $runs[] = ['text' => $text, 'bold' => $bold, 'underline' => $underline];
        }

        return ['type' => 'p', 'align' => $align, 'border' => $border, 'runs' => $runs];
    }

    private function load(string $xml): array
    {
        $dom = new DOMDocument;
        $dom->preserveWhiteSpace = true;
        $dom->loadXML($xml, LIBXML_NONET | LIBXML_PARSEHUGE);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::W_NS);

        return [$dom, $xpath];
    }

    private function plainText(string $xml): string
    {
        [, $xpath] = $this->load($xml);
        $out = '';
        foreach ($xpath->query('//w:p') as $p) {
            foreach ($xpath->query('.//w:t', $p) as $t) {
                $out .= $t->textContent;
            }
            $out .= "\n";
        }

        return $out;
    }

    /** Satukan kode isian yang terpecah ke beberapa <w:t> dalam satu paragraf. */
    private function normalize(string $xml): string
    {
        [$dom, $xpath] = $this->load($xml);

        foreach ($xpath->query('//w:p') as $p) {
            $nodes = iterator_to_array($xpath->query('.//w:t', $p));
            if (count($nodes) < 2) {
                continue;
            }

            $offsets = [];
            $full = '';
            foreach ($nodes as $i => $node) {
                $offsets[$i] = strlen($full);
                $full .= $node->textContent;
            }

            if (! preg_match_all(self::PATTERN, $full, $matches, PREG_OFFSET_CAPTURE)) {
                continue;
            }

            foreach (array_reverse($matches[0]) as [$match, $start]) {
                $end = $start + strlen($match);
                $first = $this->nodeAt($offsets, $start);
                $last = $this->nodeAt($offsets, $end - 1);
                if ($first === $last) {
                    continue;
                }

                $firstText = $nodes[$first]->textContent;
                $nodes[$first]->textContent = substr($firstText, 0, $start - $offsets[$first]).$match;
                for ($i = $first + 1; $i < $last; $i++) {
                    $nodes[$i]->textContent = '';
                }
                $lastText = $nodes[$last]->textContent;
                $nodes[$last]->textContent = substr($lastText, $end - $offsets[$last]);

                foreach ([$nodes[$first], $nodes[$last]] as $n) {
                    $n->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
                }

                // Hitung ulang offset karena isi node berubah.
                $full = '';
                foreach ($nodes as $i => $node) {
                    $offsets[$i] = strlen($full);
                    $full .= $node->textContent;
                }
            }
        }

        return $dom->saveXML();
    }

    private function nodeAt(array $offsets, int $pos): int
    {
        $index = 0;
        foreach ($offsets as $i => $offset) {
            if ($offset <= $pos) {
                $index = $i;
            }
        }

        return $index;
    }

    private function replace(string $xml, array $values): string
    {
        [$dom, $xpath] = $this->load($xml);

        foreach ($xpath->query('//w:t') as $t) {
            $text = $t->textContent;
            if (! str_contains($text, '{{')) {
                continue;
            }

            $t->textContent = preg_replace_callback(self::PATTERN, function ($m) use ($values) {
                $value = $values[$m[1]] ?? '';

                return str_replace(["\r\n", "\n"], ', ', (string) $value);
            }, $text);
            $t->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        }

        return $dom->saveXML();
    }
}
