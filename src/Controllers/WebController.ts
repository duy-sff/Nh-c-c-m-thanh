import type { InstrumentFamily, SoundSample } from '../types.ts';
import { SampleRepository, type InstrumentGroup } from '../Models/SampleRepository.ts';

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
 * WebController (src/Controllers/WebController.ts)
 * Coordinates role-based navigation, standalone route mapping (/dang-nhap, /dang-ky),
 * and prepares catalog view models for templates.
 */
export class WebController {
  static resolveRouteFromPath(pathname: string): {
    section: ActiveSection;
    authMode: 'login' | 'register';
  } {
    const normalized = pathname.toLowerCase();
    if (normalized === '/dang-ky') {
      return { section: 'auth', authMode: 'register' };
    }
    if (normalized === '/dang-nhap') {
      return { section: 'auth', authMode: 'login' };
    }
    return { section: 'home', authMode: 'login' };
  }

  static getAuthPath(mode: 'login' | 'register'): string {
    return mode === 'register' ? '/dang-ky' : '/dang-nhap';
  }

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
