<?php

namespace tests\unit\fingering;

class FingeringContentTest extends \Codeception\Test\Unit
{
    /** @return array<int,array<string,mixed>> */
    private function loadIntervalFiles(): array
    {
        $files = glob(codecept_root_dir() . 'content/fingering/*intervall*.json');
        $items = [];
        foreach ($files as $file) {
            $data = json_decode((string)file_get_contents($file), true);
            $data['_file'] = basename($file);
            $items[] = $data;
        }
        usort($items, static fn(array $a, array $b): int => $a['sorting'] <=> $b['sorting']);
        return $items;
    }

    public function testIntervalFilesAreConsistent(): void
    {
        $items = $this->loadIntervalFiles();
        $this->assertNotEmpty($items);

        $sortings = [];
        $ids = [];
        $urls = [];
        foreach ($items as $d) {
            $file = $d['_file'];
            $this->assertSame('intervall', $d['category'], $file);
            $this->assertSame(0, $d['deleted'], $file);
            $this->assertSame('Bass-Griff,Intervall', $d['tags'], $file);
            $this->assertMatchesRegularExpression('/^1-[a-z]+\d+$/', $d['notes'], $file);
            $this->assertNotEmpty($d['title'], $file);
            $this->assertNotEmpty($d['fingering'], $file);
            $this->assertNotEmpty($d['abstract'], $file);
            $this->assertNotEmpty($d['title_nominative'], $file);
            $this->assertNotEmpty($d['title_accusative'], $file);
            $this->assertNotEmpty($d['title_genitive'], $file);

            preg_match('/^(\d+)-/', $file, $m);
            $this->assertSame((int)$m[1], $d['id'], $file);
            $expectedUrl = '/tools/fingersaetze/' . preg_replace('/^\d+-tools-fingersaetze-/', '', str_replace('.json', '', $file));
            $this->assertSame($expectedUrl, $d['url'], $file);

            $sortings[] = $d['sorting'];
            $ids[] = $d['id'];
            $urls[] = $d['url'];
        }

        $this->assertSame(range(1, count($items)), $sortings, 'sorting must be contiguous 1..N');
        $this->assertCount(count($items), array_unique($ids), 'ids must be unique');
        $this->assertCount(count($items), array_unique($urls), 'urls must be unique');
    }

    public function testOctaveQualitiesAreComplete(): void
    {
        $items = $this->loadIntervalFiles();
        $byNotes = [];
        foreach ($items as $d) {
            $byNotes[$d['notes']] = $d;
        }

        $this->assertArrayHasKey('1-v8', $byNotes, 'diminished octave missing');
        $this->assertArrayHasKey('1-r8', $byNotes, 'perfect octave missing');
        $this->assertArrayHasKey('1-u8', $byNotes, 'augmented octave missing');

        $this->assertSame('Verminderte Oktave', $byNotes['1-v8']['title']);
        $this->assertSame('Reine Oktave', $byNotes['1-r8']['title']);
        $this->assertSame('Übermässige Oktave', $byNotes['1-u8']['title']);

        $this->assertSame($byNotes['1-v8']['sorting'] + 1, $byNotes['1-r8']['sorting']);
        $this->assertSame($byNotes['1-r8']['sorting'] + 1, $byNotes['1-u8']['sorting']);
    }

    public function testFindNotesMatchesActualPitchClass(): void
    {
        require_once codecept_root_dir() . 'vendor/autoload.php';

        $tuning = new \tebe\tonal\fretboard\Tuning('E-Bass', [['G2', 'G'], ['D2', 'D'], ['A1', 'A'], ['E1', 'E']]);
        $notes = [['Cb', 'm7']]; // Cb = B (chroma 11)
        $results = \tebe\tonal\fretboard\findNotes($tuning, $notes);

        $this->assertNotEmpty($results);
        $openMidi = [1 => 43, 2 => 38, 3 => 33, 4 => 28];
        foreach ($results as $f) {
            [$fret, $string] = explode('/', $f['coord']);
            $pitch = $openMidi[(int)$string] + (int)$fret;
            $noteObj = \tebe\tonal\note\get($f['note']);
            $this->assertSame(
                $noteObj->chroma,
                (($pitch % 12) + 12) % 12,
                sprintf('wrong pitch for %s at %s (pitch %d)', $f['note'], $f['coord'], $pitch)
            );
        }
    }

    public function testNotationOctaveForEnharmonicFlat(): void
    {
        require_once codecept_root_dir() . 'vendor/autoload.php';

        $noteName = 'Cb';
        $soundingPitch = 35; // B1 / Cb2
        $noteObj = \tebe\tonal\note\get($noteName);
        $naturalPcs = [0, 2, 4, 5, 7, 9, 11];
        $naturalPc = $naturalPcs[$noteObj->step];
        $octave = (int)(($soundingPitch - $naturalPc - $noteObj->alt) / 12) - 1;

        $this->assertSame(2, $octave, 'Cb at MIDI 35 must be notated as Cb2');
    }
}
