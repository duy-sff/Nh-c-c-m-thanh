import { AISearchPanel } from '../components/AISearchPanel.tsx';
import type { InstrumentFamily, SoundSample } from '../types.ts';

interface SearchTemplateProps {
  samples: SoundSample[];
  activeSampleId: string | null;
  isPlaying: boolean;
  onPlaySample: (sample: SoundSample) => void;
  onStopPlayback: () => void;
  onSwitchToBrowse: (familyFilter?: InstrumentFamily | 'Tất cả') => void;
  onSubmitFeedback: (payload: {
    queryId: string;
    sampleId: string;
    sampleTitle: string;
    predictedFamily: string;
    reason: string;
  }) => Promise<void>;
  onTrackAiSearch: () => void;
  isSignedIn: boolean;
  onRequestSignIn: () => void;
}

/**
 * SearchTemplate (mirrors templates/search.php in the MVC layout)
 */
export function SearchTemplate(props: SearchTemplateProps) {
  return <AISearchPanel {...props} />;
}
