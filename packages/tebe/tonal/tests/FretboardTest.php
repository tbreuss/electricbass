<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use tebe\tonal\fretboard\Tuning;

final class FretboardTest extends TestCase
{
    private function bassTuning(): Tuning
    {
        return new Tuning('E-Bass', [['G2', 'G'], ['D2', 'D'], ['A1', 'A'], ['E1', 'E']]);
    }

    public function testNotesDoNotMapNaturalEnharmonicSpecialsToAccidentals(): void
    {
        $notes = tebe\tonal\fretboard\notes($this->bassTuning(), 12);

        // MIDI 34 = Bb1/A#1 (fret 6 on E string). Must NOT be named as Cb.
        $this->assertContains('Bb', $notes['6/4']);
        $this->assertContains('A#', $notes['6/4']);
        $this->assertNotContains('Cb', $notes['6/4']);
        $this->assertNotContains('Cb2', $notes['6/4']);

        // MIDI 35 = B1 (fret 7 on E string). Cb is a valid enharmonic.
        $this->assertContains('B', $notes['7/4']);
        $this->assertContains('Cb', $notes['7/4']);
        $this->assertContains('Cb2', $notes['7/4']);
    }

    public function testFindNotesReturnsOnlyMatchingPitchClasses(): void
    {
        $results = tebe\tonal\fretboard\findNotes($this->bassTuning(), [['Cb', 'm7']]);
        $this->assertNotEmpty($results);

        $openMidi = [1 => 43, 2 => 38, 3 => 33, 4 => 28];
        foreach ($results as $f) {
            [$fret, $string] = explode('/', $f['coord']);
            $pitch = $openMidi[(int)$string] + (int)$fret;
            $noteObj = tebe\tonal\note\get($f['note']);
            $this->assertSame(
                $noteObj->chroma,
                (($pitch % 12) + 12) % 12,
                sprintf('wrong pitch for %s at %s (pitch %d)', $f['note'], $f['coord'], $pitch)
            );
        }
    }
}
