import { ArrowRight, AudioWaveform, Lock, Music2 } from 'lucide-react';
import {
  FAMILY_IMAGE_MAP,
  HERO_STUDIO_IMAGE,
  INSTRUMENT_FAMILIES,
} from '../data/seedCatalog.ts';
import type { InstrumentFamily, SoundSample } from '../types.ts';
import { InstrumentEmblem } from '../components/BrandLogo.tsx';
import type { ActiveSection } from '../Controllers/WebController.ts';

interface HomeTemplateProps {
  publishedSamples: SoundSample[];
  isSignedIn: boolean;
  heroImgFailed: boolean;
  failedFamilyImages: Record<string, boolean>;
  onHeroImgError: () => void;
  onFamilyImgError: (family: InstrumentFamily) => void;
  onNavigate: (section: ActiveSection) => void;
  onSelectFamily: (family: InstrumentFamily | 'Tất cả') => void;
  onOpenRegister: () => void;
}

/**
 * HomeTemplate (src/templates/HomeTemplate.tsx)
 * Dedicated landing page view rendered inside LayoutTemplate.
 */
export function HomeTemplate({
  publishedSamples,
  isSignedIn,
  heroImgFailed,
  failedFamilyImages,
  onHeroImgError,
  onFamilyImgError,
  onNavigate,
  onSelectFamily,
  onOpenRegister,
}: HomeTemplateProps) {
  return (
    <div className="space-y-8">
      {/* Hero 2-column split */}
      <section className="bg-white border border-slate-200 rounded-xl overflow-hidden grid grid-cols-1 lg:grid-cols-12 items-stretch">
        <div className="lg:col-span-6 p-6 sm:p-10 flex flex-col justify-between space-y-6">
          <div className="space-y-4">
            <p className="text-xs font-medium text-amber-800">
              Kho âm mẫu nhạc cụ chuẩn phòng thu · Tìm kiếm âm sắc bằng AI
            </p>
            <h1 className="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900 leading-tight">
              Tìm nhạc cụ qua âm mẫu và nhận diện giai điệu tức thì
            </h1>
            <p className="text-base text-slate-600 leading-relaxed max-w-xl">
              Duyệt kho nốt mẫu theo họ nhạc cụ và cao độ, so sánh trực tiếp hai âm sắc A/B, hoặc tải lên đoạn ghi âm để AI phân tích nhạc cụ và nốt nhạc gần nhất.
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-3 pt-2">
            <button
              type="button"
              onClick={() => onNavigate('library')}
              className="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium bg-amber-700 text-white rounded-lg hover:bg-amber-800 transition-colors whitespace-nowrap"
            >
              Mở kho âm thanh
              <ArrowRight className="w-4 h-4" />
            </button>
            {isSignedIn ? (
              <button
                type="button"
                onClick={() => onNavigate('ai-search')}
                className="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium bg-white border border-slate-300 text-slate-900 rounded-lg hover:bg-slate-100 transition-colors whitespace-nowrap"
              >
                <AudioWaveform className="w-4 h-4" />
                Tải âm mẫu &amp; Nhận diện AI
              </button>
            ) : (
              <button
                type="button"
                onClick={onOpenRegister}
                className="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium bg-white border border-slate-300 text-slate-900 rounded-lg hover:bg-slate-100 transition-colors whitespace-nowrap"
              >
                Đăng ký để dùng AI &amp; So sánh A/B
              </button>
            )}
          </div>
        </div>

        <div className="lg:col-span-6 relative min-h-[260px] bg-slate-900">
          {!heroImgFailed ? (
            <img
              src={HERO_STUDIO_IMAGE}
              alt="Phòng thu âm nhạc cụ mộc với đàn guitar acoustic, đại dương cầm, kèn đồng và micro thu âm"
              referrerPolicy="no-referrer"
              onError={onHeroImgError}
              className="w-full h-full lg:h-full object-cover"
            />
          ) : (
            <div className="w-full h-full flex flex-col items-center justify-center text-slate-300 p-8 gap-2">
              <Music2 className="w-10 h-10 text-amber-500" />
              <span className="text-sm font-medium">Phòng thu Âm Sắc Studio</span>
            </div>
          )}
        </div>
      </section>

      {/* 5 Instrument Family Visual Cards */}
      <section aria-labelledby="family-gallery-heading" className="space-y-4">
        <div className="flex items-center justify-between">
          <h2 id="family-gallery-heading" className="text-lg font-semibold text-slate-900">
            Khám phá theo họ nhạc cụ
          </h2>
          <button
            type="button"
            onClick={() => {
              onSelectFamily('Tất cả');
              onNavigate('library');
            }}
            className="text-xs font-medium text-amber-800 hover:underline"
          >
            Xem toàn bộ kho ({publishedSamples.length} mẫu)
          </button>
        </div>

        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
          {INSTRUMENT_FAMILIES.map((fam) => {
            const famNotes = publishedSamples.filter((s) => s.family === fam);
            const instCount = new Set(famNotes.map((s) => s.instrumentName.toLowerCase())).size;
            const imgBroken = failedFamilyImages[fam];

            return (
              <button
                key={fam}
                type="button"
                onClick={() => {
                  onSelectFamily(fam);
                  onNavigate('library');
                }}
                className="group text-left bg-white border border-slate-200 hover:border-amber-700 rounded-xl overflow-hidden transition-colors"
              >
                <div className="aspect-[4/3] bg-slate-900 relative overflow-hidden">
                  {!imgBroken ? (
                    <img
                      src={FAMILY_IMAGE_MAP[fam]}
                      alt={`Nhạc cụ họ ${fam}`}
                      referrerPolicy="no-referrer"
                      onError={() => onFamilyImgError(fam)}
                      className="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-200"
                    />
                  ) : (
                    <div className="w-full h-full flex items-center justify-center text-slate-300">
                      <Music2 className="w-7 h-7" />
                    </div>
                  )}
                  <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/25 to-transparent flex items-end justify-between p-3">
                    <div>
                      <p className="text-sm font-semibold text-white">Họ {fam}</p>
                      <p className="text-xs text-slate-200 font-mono tabular-nums">
                        {instCount} nhạc cụ · {famNotes.length} nốt
                      </p>
                    </div>
                    <span className="text-amber-400">
                      <InstrumentEmblem family={fam} className="w-5 h-5" />
                    </span>
                  </div>
                </div>
              </button>
            );
          })}
        </div>
      </section>

      {/* Quick Home Feature Pathways */}
      <section className="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div className="bg-white border border-slate-200 rounded-xl p-6 flex flex-col justify-between space-y-4">
          <div className="space-y-1.5">
            <div className="flex items-center justify-between gap-2">
              <h3 className="text-base font-semibold text-slate-900">Nhận diện giai điệu AI</h3>
              {!isSignedIn && (
                <Lock className="w-4 h-4 text-slate-400 shrink-0" aria-label="Cần đăng nhập" />
              )}
            </div>
            <p className="text-sm text-slate-600">
              Tải lên file âm thanh hoặc ghi âm nốt nhạc để AI xác định nhạc cụ và đối chiếu kho mẫu.
            </p>
            {!isSignedIn && (
              <p className="text-xs text-amber-800 font-medium pt-1">
                Cần đăng nhập tài khoản để sử dụng tính năng này.
              </p>
            )}
          </div>
          <button
            type="button"
            onClick={() => (isSignedIn ? onNavigate('ai-search') : onOpenRegister())}
            className="inline-flex items-center gap-1.5 text-sm font-medium text-amber-800 hover:text-amber-900"
          >
            {isSignedIn ? 'Mở trang Nhận diện AI' : 'Đăng nhập / Đăng ký để mở'}
            <ArrowRight className="w-4 h-4" />
          </button>
        </div>

        <div className="bg-white border border-slate-200 rounded-xl p-6 flex flex-col justify-between space-y-4">
          <div className="space-y-1.5">
            <div className="flex items-center justify-between gap-2">
              <h3 className="text-base font-semibold text-slate-900">So sánh âm sắc A/B</h3>
              {!isSignedIn && (
                <Lock className="w-4 h-4 text-slate-400 shrink-0" aria-label="Cần đăng nhập" />
              )}
            </div>
            <p className="text-sm text-slate-600">
              Chọn hai mẫu bất kỳ (hoặc tải tệp ngoài) để nghe đối chiếu trực tiếp hoặc phát nối tiếp.
            </p>
            {!isSignedIn && (
              <p className="text-xs text-amber-800 font-medium pt-1">
                Cần đăng nhập tài khoản để sử dụng tính năng này.
              </p>
            )}
          </div>
          <button
            type="button"
            onClick={() => (isSignedIn ? onNavigate('compare') : onOpenRegister())}
            className="inline-flex items-center gap-1.5 text-sm font-medium text-amber-800 hover:text-amber-900"
          >
            {isSignedIn ? 'Mở trang So sánh A/B' : 'Đăng nhập / Đăng ký để mở'}
            <ArrowRight className="w-4 h-4" />
          </button>
        </div>

        <div className="bg-white border border-slate-200 rounded-xl p-6 flex flex-col justify-between space-y-4">
          <div className="space-y-1.5">
            <div className="flex items-center justify-between gap-2">
              <h3 className="text-base font-semibold text-slate-900">Đóng góp âm mẫu mới</h3>
              {!isSignedIn && (
                <Lock className="w-4 h-4 text-slate-400 shrink-0" aria-label="Cần đăng nhập" />
              )}
            </div>
            <p className="text-sm text-slate-600">
              Tải lên mẫu thu của bạn để chia sẻ cùng cộng đồng và đánh giá chất lượng âm thanh.
            </p>
            {!isSignedIn && (
              <p className="text-xs text-amber-800 font-medium pt-1">
                Cần đăng nhập tài khoản để sử dụng tính năng này.
              </p>
            )}
          </div>
          <button
            type="button"
            onClick={() => (isSignedIn ? onNavigate('contribute') : onOpenRegister())}
            className="inline-flex items-center gap-1.5 text-sm font-medium text-amber-800 hover:text-amber-900"
          >
            {isSignedIn ? 'Đi tới trang Đóng góp' : 'Đăng nhập / Đăng ký để mở'}
            <ArrowRight className="w-4 h-4" />
          </button>
        </div>
      </section>
    </div>
  );
}
