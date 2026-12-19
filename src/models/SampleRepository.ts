import type { InstrumentFamily, SoundSample } from '../types.ts';

export interface InstrumentGroup {
  key: string;
  instrumentName: string;
  family: InstrumentFamily;
  notes: SoundSample[];
  totalPlays: number;
  totalDownloads: number;
  totalRatingSum: number;
  totalRatingCount: number;
  source: string;
  license: string;
}

/**
 * SampleRepository (mirrors src/Models/SampleRepository.php in the MVC layout)
 * Responsible for querying, sorting, filtering, and grouping sound samples by main instrument.
 */
export class SampleRepository {
  static groupByInstrument(samples: SoundSample[]): InstrumentGroup[] {
    const map = new Map<string, InstrumentGroup>();

    for (const sample of samples) {
      const normalizedName = sample.instrumentName.trim();
      const key = `${sample.family}::${normalizedName.toLowerCase()}`;
      const existing = map.get(key);

      if (!existing) {
        map.set(key, {
          key,
          instrumentName: normalizedName,
          family: sample.family,
          notes: [sample],
          totalPlays: sample.playCount,
          totalDownloads: sample.downloadCount,
          totalRatingSum: sample.ratingSum,
          totalRatingCount: sample.ratingCount,
          source: sample.source,
          license: sample.license,
        });
      } else {
        existing.notes.push(sample);
        existing.totalPlays += sample.playCount;
        existing.totalDownloads += sample.downloadCount;
        existing.totalRatingSum += sample.ratingSum;
        existing.totalRatingCount += sample.ratingCount;
      }
    }

    // Sort notes inside each instrument from lowest frequency to highest frequency
    const groups = Array.from(map.values()).map((group) => ({
      ...group,
      notes: [...group.notes].sort((a, b) => a.frequencyHz - b.frequencyHz),
    }));

    return groups.sort((a, b) => b.totalPlays - a.totalPlays);
  }

  static filterPublished(
    samples: SoundSample[],
    options: {
      searchTerm: string;
      familyFilter: InstrumentFamily | 'Tất cả';
      pitchFilter: string;
    }
  ): SoundSample[] {
    const q = options.searchTerm.trim().toLowerCase();
    return samples.filter((s) => {
      if (s.status !== 'published') return false;
      if (options.familyFilter !== 'Tất cả' && s.family !== options.familyFilter) return false;
      if (options.pitchFilter !== 'Tất cả' && s.pitch !== options.pitchFilter) return false;
      if (
        q &&
        !s.title.toLowerCase().includes(q) &&
        !s.instrumentName.toLowerCase().includes(q) &&
        !s.pitch.toLowerCase().includes(q) &&
        !s.family.toLowerCase().includes(q)
      ) {
        return false;
      }
      return true;
    });
  }

  static listAvailablePitches(samples: SoundSample[]): string[] {
    const map = new Map<string, number>();
    for (const s of samples) {
      if (!map.has(s.pitch) || (map.get(s.pitch) ?? 0) > s.frequencyHz) {
        map.set(s.pitch, s.frequencyHz);
      }
    }
    const sorted = Array.from(map.entries())
      .sort((a, b) => a[1] - b[1])
      .map(([pitch]) => pitch);
    return ['Tất cả', ...sorted];
  }

  static getAverageRating(ratingSum: number, ratingCount: number): string {
    return ratingCount > 0 ? (ratingSum / ratingCount).toFixed(1) : '—';
  }
}
