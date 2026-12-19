import type { InstrumentFamily, SoundSample } from '../types.ts';
import { SampleRepository, type InstrumentGroup } from '../models/SampleRepository.ts';

export type ActiveSection =
  | 'home'
  | 'library'
  | 'ai-search'
  | 'compare'
  | 'contribute'
  | 'auth'
  | 'admin';

export interface NavItem {
  id: ActiveSection;
  label: string;
}

/**
 * WebController (mirrors src/Controllers/WebController.php in the MVC layout)
 * Coordinates role-based navigation routes and prepares catalog view models for templates.
 */
export class WebController {
  static getNavigationItems(isAdmin: boolean): NavItem[] {
    if (isAdmin) {
      return [
        { id: 'home', label: 'Trang chủ' },
        { id: 'library', label: 'Kho âm thanh' },
        { id: 'ai-search', label: 'Nhận diện AI' },
        { id: 'compare', label: 'So sánh A/B' },
        { id: 'admin', label: 'Quản trị' },
      ];
    }
    return [
      { id: 'home', label: 'Trang chủ' },
      { id: 'library', label: 'Kho âm thanh' },
      { id: 'ai-search', label: 'Nhận diện AI' },
      { id: 'compare', label: 'So sánh A/B' },
      { id: 'contribute', label: 'Đóng góp' },
    ];
  }

  static buildLibraryViewModel(
    samples: SoundSample[],
    filters: {
      searchTerm: string;
      familyFilter: InstrumentFamily | 'Tất cả';
      pitchFilter: string;
    }
  ): {
    filteredSamples: SoundSample[];
    instrumentGroups: InstrumentGroup[];
    availablePitches: string[];
  } {
    const published = samples.filter((s) => s.status === 'published');
    const availablePitches = SampleRepository.listAvailablePitches(published);
    const filteredSamples = SampleRepository.filterPublished(published, filters);
    const instrumentGroups = SampleRepository.groupByInstrument(filteredSamples);

    return {
      filteredSamples,
      instrumentGroups,
      availablePitches,
    };
  }
}
