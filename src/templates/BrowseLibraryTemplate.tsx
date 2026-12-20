import { useState } from 'react';
import {
  ChevronDown,
  ChevronUp,
  Download,
  MessageSquare,
  Music2,
  Play,
  Search,
  Square,
  Star,
  Volume2,
} from 'lucide-react';
import type { InstrumentFamily, SampleComment, SoundSample } from '../types.ts';
import type { InstrumentGroup } from '../Models/SampleRepository.ts';
import { SampleRepository } from '../Models/SampleRepository.ts';
import { getInstrumentImage, INSTRUMENT_FAMILIES } from '../data/seedCatalog.ts';
import { InstrumentEmblem } from '../components/BrandLogo.tsx';

interface BrowseLibraryTemplateProps {
  instrumentGroups: InstrumentGroup[];
  totalFilteredNotes: number;
  comments: SampleComment[];
  dataLoading: boolean;
  searchTerm: string;
  familyFilter: InstrumentFamily | 'Tất cả';
  pitchFilter: string;
  availablePitches: string[];
  activeSampleId: string | null;
  isPlaying: boolean;
  sampleAId: string;
  sampleBId: string;
  canCompare?: boolean;
  failedFamilyImages: Record<string, boolean>;
  onImageError: (family: InstrumentFamily) => void;
  onSearchTermChange: (val: string) => void;
  onFamilyFilterChange: (val: InstrumentFamily | 'Tất cả') => void;
  onPitchFilterChange: (val: string) => void;
  onResetFilters: () => void;
  onPlaySample: (sample: SoundSample) => void;
  onStopPlayback: () => void;
  onSelectA: (sampleId: string) => void;
  onSelectB: (sampleId: string) => void;
  onOpenDetail: (sampleId: string) => void;
  onDownloadSample: (sample: SoundSample) => void;
}

/**
 * BrowseLibraryTemplate (mirrors templates/browse.php in the MVC layout)
 * Renders one cohesive card/frame per main instrument (Violin, Guitar, Piano, etc.)
 * with an interactive note selector inside each frame to audition & compare pitches.
 */
export function BrowseLibraryTemplate({
  instrumentGroups,
  totalFilteredNotes,
  comments,
  dataLoading,
  searchTerm,
  familyFilter,
  pitchFilter,
  availablePitches,
  activeSampleId,
  isPlaying,
  sampleAId,
  sampleBId,
  canCompare = true,
  failedFamilyImages,
  onImageError,
  onSearchTermChange,
  onFamilyFilterChange,
  onPitchFilterChange,
  onResetFilters,
  onPlaySample,
  onStopPlayback,
  onSelectA,
  onSelectB,
  onOpenDetail,
  onDownloadSample,
}: BrowseLibraryTemplateProps) {
  const [selectedNoteByGroup, setSelectedNoteByGroup] = useState<Record<string, string>>({});
  const [expandedSourceGroups, setExpandedSourceGroups] = useState<Record<string, boolean>>({});
  const [failedGroupImages, setFailedGroupImages] = useState<Record<string, boolean>>({});

  const resolveActiveNote = (group: InstrumentGroup): SoundSample => {
    const pickedId = selectedNoteByGroup[group.key];
    if (pickedId) {
      const match = group.notes.find((n) => n.id === pickedId);
      if (match) return match;
    }
    // If a note from this group is currently playing, show it
    if (activeSampleId) {
      const playingMatch = group.notes.find((n) => n.id === activeSampleId);
      if (playingMatch) return playingMatch;
    }
    // Default to middle pitch note for balanced preview
    const midIdx = Math.floor(group.notes.length / 2);
    return group.notes[midIdx] ?? group.notes[0];
  };

  return (
    <div className="space-y-6">
      <section
        aria-labelledby="library-browse-heading"
        className="bg-white border border-slate-200 rounded-xl p-6 space-y-6"
      >
        <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-200 pb-4">
          <div>
            <h2 id="library-browse-heading" className="text-xl font-semibold text-slate-900">
              Kho âm thanh nhạc cụ ({instrumentGroups.length} nhạc cụ · {totalFilteredNotes} nốt mẫu)
            </h2>
            <p className="text-sm text-slate-600 mt-0.5">
              {canCompare
                ? 'Mỗi khung là một loại nhạc cụ chính. Chọn trực tiếp các nốt bên trong từng khung để nghe thử, so sánh A/B hoặc tải tệp WAV.'
                : 'Tài khoản Khách có thể duyệt và nghe toàn bộ nốt mẫu. Đăng nhập tài khoản để dùng So sánh A/B, Nhận diện AI, Đánh giá và Đóng góp.'}
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-3">
            <div className="relative">
              <Search className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                type="search"
                aria-label="Tìm tên mẫu hoặc nhạc cụ"
                value={searchTerm}
                onChange={(e) => onSearchTermChange(e.target.value)}
                placeholder="Tìm Violin, Guitar, C4..."
                className="pl-9 pr-3 py-2 text-sm bg-white border border-slate-300 rounded-lg w-56"
              />
            </div>

            <select
              aria-label="Lọc theo họ nhạc cụ"
              value={familyFilter}
              onChange={(e) =>
                onFamilyFilterChange(e.target.value as InstrumentFamily | 'Tất cả')
              }
              className="px-3 py-2 text-sm bg-white border border-slate-300 rounded-lg"
            >
              <option value="Tất cả">Tất cả họ nhạc cụ</option>
              {INSTRUMENT_FAMILIES.map((f) => (
                <option key={f} value={f}>
                  Họ {f}
                </option>
              ))}
            </select>

            <select
              aria-label="Lọc theo cao độ"
              value={pitchFilter}
              onChange={(e) => onPitchFilterChange(e.target.value)}
              className="px-3 py-2 text-sm font-mono bg-white border border-slate-300 rounded-lg"
            >
              {availablePitches.map((p) => (
                <option key={p} value={p}>
                  {p === 'Tất cả' ? 'Tất cả cao độ' : `Cao độ ${p}`}
                </option>
              ))}
            </select>
          </div>
        </div>

        {/* Quick family switcher tabs */}
        <div className="flex items-center gap-1.5 overflow-x-auto pb-1">
          {(['Tất cả', ...INSTRUMENT_FAMILIES] as const).map((fam) => (
            <button
              key={fam}
              type="button"
              onClick={() => onFamilyFilterChange(fam)}
              className={`px-3 py-1.5 text-xs font-medium rounded-lg border transition-colors whitespace-nowrap shrink-0 ${
                familyFilter === fam
                  ? 'bg-slate-900 border-slate-900 text-white'
                  : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
              }`}
            >
              {fam === 'Tất cả' ? 'Tất cả họ' : `Họ ${fam}`}
            </button>
          ))}
        </div>

        {dataLoading ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            {[1, 2, 3].map((n) => (
              <div
                key={n}
                className="h-80 rounded-xl border border-slate-200 bg-slate-50 animate-pulse"
              />
            ))}
          </div>
        ) : instrumentGroups.length === 0 ? (
          <div className="py-12 text-center space-y-3">
            <p className="text-base font-semibold text-slate-900">
              Không tìm thấy nhạc cụ phù hợp bộ lọc
            </p>
            <button
              type="button"
              onClick={onResetFilters}
              className="px-4 py-2 text-xs font-medium bg-slate-900 text-white rounded-lg"
            >
              Đặt lại bộ lọc
            </button>
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            {instrumentGroups.map((group) => {
              const activeNote = resolveActiveNote(group);
              const isCurrentPlaying = activeSampleId === activeNote.id && isPlaying;
              const isAnyNotePlaying =
                isPlaying && group.notes.some((n) => n.id === activeSampleId);
              const noteComments = comments.filter(
                (c) => c.sampleId === activeNote.id && c.status !== 'hidden'
              );
              const commentCount = noteComments.length;
              const realRatingSum = noteComments.reduce((sum, c) => sum + c.rating, 0);
              const avgRating = SampleRepository.getAverageRating(realRatingSum, commentCount);
              const sourceExpanded = Boolean(expandedSourceGroups[group.key]);

              return (
                <article
                  key={group.key}
                  className={`border rounded-xl overflow-hidden flex flex-col justify-between transition-colors ${
                    isAnyNotePlaying
                      ? 'border-amber-700 bg-amber-50/15'
                      : 'border-slate-200 bg-white hover:border-slate-300'
                  }`}
                >
                  <div>
                    {/* Instrument Visual Header */}
                    <div className="aspect-[16/9] bg-slate-900 relative overflow-hidden">
                      {!failedGroupImages[group.key] ? (
                        <img
                          src={getInstrumentImage(group.instrumentName, group.family)}
                          alt={`${group.instrumentName} — Họ ${group.family}`}
                          referrerPolicy="no-referrer"
                          onError={() =>
                            setFailedGroupImages((prev) => ({ ...prev, [group.key]: true }))
                          }
                          className="w-full h-full object-cover"
                        />
                      ) : (
                        <div className="w-full h-full flex items-center justify-center text-slate-300">
                          <Music2 className="w-7 h-7" />
                        </div>
                      )}
                      <div className="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent flex flex-col justify-between p-3.5">
                        <div className="flex items-center justify-between">
                          <span className="inline-flex items-center gap-1.5 text-xs font-medium text-amber-300">
                            <InstrumentEmblem family={group.family} className="w-4 h-4" />
                            Họ {group.family}
                          </span>
                          <span className="text-xs font-mono text-slate-200 tabular-nums">
                            {group.notes.length} nốt
                          </span>
                        </div>
                        <div className="flex items-end justify-between gap-2">
                          <h3 className="text-lg font-bold text-white leading-tight">
                            {group.instrumentName}
                          </h3>
                          <span className="text-xs font-mono text-amber-200 tabular-nums shrink-0">
                            {activeNote.pitch} · {activeNote.frequencyHz.toFixed(0)} Hz
                          </span>
                        </div>
                      </div>
                    </div>

                    {/* Note Selector Matrix inside the Instrument Frame */}
                    <div className="p-5 pb-0 space-y-4">
                      <div className="space-y-2">
                        <div className="flex items-center justify-between text-xs">
                          <span className="font-semibold text-slate-800 flex items-center gap-1.5">
                            {isAnyNotePlaying ? (
                              <Volume2 className="w-3.5 h-3.5 text-amber-700" />
                            ) : (
                              <Music2 className="w-3.5 h-3.5 text-slate-500" />
                            )}
                            Chọn nốt nhạc để nghe
                          </span>
                          <span className="font-mono text-slate-500 tabular-nums">
                            Đang chọn: <strong className="text-slate-900">{activeNote.pitch}</strong>
                          </span>
                        </div>

                        <div
                          role="group"
                          aria-label={`Chọn nốt nhạc cho ${group.instrumentName}`}
                          className="grid grid-cols-4 sm:grid-cols-5 gap-1.5"
                        >
                          {group.notes.map((note) => {
                            const isSelected = note.id === activeNote.id;
                            const isThisPlaying = activeSampleId === note.id && isPlaying;
                            return (
                              <button
                                key={note.id}
                                type="button"
                                aria-pressed={isSelected}
                                title={`Chọn và phát ${note.title} (${note.frequencyHz.toFixed(1)} Hz)`}
                                onClick={() => {
                                  setSelectedNoteByGroup((prev) => ({
                                    ...prev,
                                    [group.key]: note.id,
                                  }));
                                  if (isThisPlaying) {
                                    onStopPlayback();
                                  } else {
                                    onPlaySample(note);
                                  }
                                }}
                                className={`px-2 py-2 rounded-lg border text-center transition-colors ${
                                  isThisPlaying
                                    ? 'bg-amber-700 border-amber-700 text-white'
                                    : isSelected
                                      ? 'bg-slate-900 border-slate-900 text-white'
                                      : 'bg-slate-50 border-slate-200 text-slate-800 hover:border-amber-600 hover:bg-amber-50'
                                }`}
                              >
                                <span className="block text-xs font-mono font-semibold leading-none">
                                  {note.pitch}
                                </span>
                                <span
                                  className={`block text-[10px] font-mono tabular-nums mt-1 leading-none ${
                                    isThisPlaying || isSelected ? 'text-slate-200' : 'text-slate-500'
                                  }`}
                                >
                                  {Math.round(note.frequencyHz)}Hz
                                </span>
                              </button>
                            );
                          })}
                        </div>
                      </div>

                      {/* Selected Note Metadata */}
                      <div className="pt-2 border-t border-slate-100 space-y-1.5">
                        <div className="flex items-center justify-between text-xs">
                          <span className="font-medium text-slate-900 truncate">
                            {activeNote.title}
                          </span>
                          <span className="inline-flex items-center gap-1 font-mono tabular-nums text-slate-600 shrink-0">
                            <Star
                              className={`w-3.5 h-3.5 ${
                                commentCount > 0
                                  ? 'fill-amber-500 text-amber-500'
                                  : 'text-slate-300'
                              }`}
                            />
                            {avgRating} ({commentCount})
                          </span>
                        </div>
                        <div className="flex items-center justify-between text-xs text-slate-500 font-mono tabular-nums">
                          <span>
                            {activeNote.frequencyHz.toFixed(1)} Hz · {activeNote.durationSec.toFixed(1)}s
                          </span>
                          <span>
                            {activeNote.playCount} nghe · {activeNote.downloadCount} tải
                          </span>
                        </div>
                      </div>

                      {/* Collapsible Source & License Info */}
                      <div>
                        <button
                          type="button"
                          aria-expanded={sourceExpanded}
                          onClick={() =>
                            setExpandedSourceGroups((prev) => ({
                              ...prev,
                              [group.key]: !prev[group.key],
                            }))
                          }
                          className="inline-flex items-center gap-1 text-xs font-medium text-slate-600 hover:text-slate-900"
                        >
                          {sourceExpanded ? (
                            <ChevronUp className="w-3.5 h-3.5" />
                          ) : (
                            <ChevronDown className="w-3.5 h-3.5" />
                          )}
                          Thông tin nguồn &amp; giấy phép
                        </button>

                        {sourceExpanded && (
                          <div className="mt-2 p-3 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-700 space-y-1">
                            <p>
                              <span className="text-slate-500">Nguồn: </span>
                              {activeNote.source}
                            </p>
                            <p>
                              <span className="text-slate-500">Giấy phép: </span>
                              {activeNote.license}
                            </p>
                          </div>
                        )}
                      </div>
                    </div>
                  </div>

                  {/* Action Controls for the Selected Note */}
                  <div className="p-5 pt-3 space-y-2.5 border-t border-slate-100 mt-4">
                    {isCurrentPlaying ? (
                      <button
                        type="button"
                        onClick={onStopPlayback}
                        className="w-full inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors"
                      >
                        <Square className="w-3.5 h-3.5" />
                        Dừng: {activeNote.title}
                      </button>
                    ) : (
                      <button
                        type="button"
                        onClick={() => onPlaySample(activeNote)}
                        className="w-full inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-medium bg-white border border-slate-300 text-slate-900 rounded-lg hover:bg-slate-100 transition-colors"
                      >
                        <Play className="w-3.5 h-3.5" />
                        Phát: {activeNote.title}
                      </button>
                    )}

                    <div className="flex items-center justify-between gap-2 text-xs">
                      {canCompare ? (
                        <div className="flex items-center gap-1.5">
                          <button
                            type="button"
                            onClick={() => onSelectA(activeNote.id)}
                            className={`px-2 py-1 rounded border transition-colors ${
                              sampleAId === activeNote.id
                                ? 'border-amber-700 bg-amber-50 text-amber-900 font-medium'
                                : 'border-slate-200 text-slate-600 hover:bg-slate-100'
                            }`}
                          >
                            Chọn A
                          </button>
                          <button
                            type="button"
                            onClick={() => onSelectB(activeNote.id)}
                            className={`px-2 py-1 rounded border transition-colors ${
                              sampleBId === activeNote.id
                                ? 'border-amber-700 bg-amber-50 text-amber-900 font-medium'
                                : 'border-slate-200 text-slate-600 hover:bg-slate-100'
                            }`}
                          >
                            Chọn B
                          </button>
                        </div>
                      ) : (
                        <span className="text-[11px] text-slate-500">Chế độ Khách: nghe &amp; xem</span>
                      )}

                      <div className="flex items-center gap-1.5">
                        <button
                          type="button"
                          onClick={() => onOpenDetail(activeNote.id)}
                          className="inline-flex items-center gap-1 px-2.5 py-1 border border-slate-200 rounded text-slate-700 hover:bg-slate-100"
                        >
                          <MessageSquare className="w-3 h-3" />
                          Đánh giá ({commentCount})
                        </button>
                        <button
                          type="button"
                          onClick={() => onDownloadSample(activeNote)}
                          aria-label={`Tải file WAV của ${activeNote.title}`}
                          title={`Tải xuống WAV (${activeNote.title})`}
                          className="p-1.5 border border-slate-200 rounded text-slate-700 hover:bg-slate-100"
                        >
                          <Download className="w-3.5 h-3.5" />
                        </button>
                      </div>
                    </div>
                  </div>
                </article>
              );
            })}
          </div>
        )}
      </section>
    </div>
  );
}
