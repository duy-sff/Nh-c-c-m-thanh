import {
  ABComparePanel,
  type CompareSourceMode,
  type ExternalCompareFile,
} from '../components/ABComparePanel.tsx';
import type { SoundSample } from '../types.ts';

interface CompareTemplateProps {
  samples: SoundSample[];
  sampleAId: string;
  sampleBId: string;
  modeA: CompareSourceMode;
  modeB: CompareSourceMode;
  externalA: ExternalCompareFile | null;
  externalB: ExternalCompareFile | null;
  onModeAChange: (mode: CompareSourceMode) => void;
  onModeBChange: (mode: CompareSourceMode) => void;
  onSelectA: (id: string) => void;
  onSelectB: (id: string) => void;
  onUploadExternalA: (file: ExternalCompareFile | null) => void;
  onUploadExternalB: (file: ExternalCompareFile | null) => void;
  activeSampleId: string | null;
  isPlaying: boolean;
  compareSequenceState: 'idle' | 'playing-a' | 'pause-gap' | 'playing-b';
  onPlaySample: (sample: SoundSample) => void;
  onStopPlayback: () => void;
  onPlaySequentialAB: () => void;
}

/**
 * CompareTemplate (src/templates/CompareTemplate.tsx)
 * Wrapper template for dual-source A/B comparison studio.
 */
export function CompareTemplate(props: CompareTemplateProps) {
  return <ABComparePanel {...props} />;
}
