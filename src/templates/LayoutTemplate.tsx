import type { ReactNode } from 'react';
import { AlertCircle, Lock, LogIn, LogOut, Square, Volume2 } from 'lucide-react';
import { BrandLogo } from '../components/BrandLogo.tsx';
import type { ActiveSection, NavItem } from '../Controllers/WebController.ts';

interface LayoutTemplateProps {
  children: ReactNode;
  activeSection: ActiveSection;
  navItems: NavItem[];
  authReady: boolean;
  isSignedIn: boolean;
  isGuest?: boolean;
  isAdmin: boolean;
  displayName?: string;
  authError: string | null;
  audioErrorText: string | null;
  audioStatusText: string;
  isPlaying: boolean;
  onNavigate: (section: ActiveSection) => void;
  onOpenAuth: () => void;
  onSignOut: () => void;
  onClearAuthError: () => void;
  onStopPlayback: () => void;
  onTriggerBrokenAudioCheck: () => void;
}

/**
 * LayoutTemplate (mirrors templates/layout.php in the MVC layout)
 * Shared application chrome: Top Bar, Mobile Menu, Live Audio Status Bar, and Footer.
 */
export function LayoutTemplate({
  children,
  activeSection,
  navItems,
  authReady,
  isSignedIn,
  isGuest = false,
  isAdmin,
  displayName,
  authError,
  audioErrorText,
  audioStatusText,
  isPlaying,
  onNavigate,
  onOpenAuth,
  onSignOut,
  onClearAuthError,
  onStopPlayback,
  onTriggerBrokenAudioCheck,
}: LayoutTemplateProps) {
  return (
    <div id="top" className="min-h-screen flex flex-col bg-[#F8FAFC] text-[#0F172A]">
      {/* TOP BAR CONTRACT: 3 zones separated by gap-8 */}
      <header className="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4 sm:gap-8">
          {/* Zone 1: Brand wordmark */}
          <a
            href="#top"
            onClick={(e) => {
              e.preventDefault();
              onNavigate('home');
            }}
            className="inline-flex items-center gap-2 text-base sm:text-lg font-bold tracking-tight text-slate-900 whitespace-nowrap shrink-0"
          >
            <BrandLogo size={28} />
            <span>Âm Sắc Studio</span>
          </a>

          {/* Zone 2: Desktop single-line nav links (Admin visible strictly to Admin) */}
          <nav
            aria-label="Điều hướng chính"
            className="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600"
          >
            {navItems.map((item) => (
              <button
                key={item.id}
                type="button"
                onClick={() => onNavigate(item.id)}
                title={item.locked ? 'Đăng nhập hoặc đăng ký tài khoản để sử dụng' : undefined}
                className={`inline-flex items-center gap-1 py-1 transition-colors whitespace-nowrap shrink-0 border-b-2 ${
                  activeSection === item.id
                    ? 'text-slate-900 border-amber-700'
                    : item.locked
                      ? 'border-transparent text-slate-500 hover:text-slate-900'
                      : 'border-transparent hover:text-slate-900'
                }`}
              >
                <span>{item.label}</span>
                {item.locked && (
                  <Lock className="w-3 h-3 text-amber-700/80 shrink-0" aria-label="Cần đăng nhập" />
                )}
              </button>
            ))}
          </nav>

          {/* Zone 3: 1 primary action */}
          <div className="flex items-center gap-2 shrink-0">
            {!authReady ? (
              <span className="text-xs text-slate-400 whitespace-nowrap">Đang tải...</span>
            ) : isSignedIn ? (
              <button
                type="button"
                onClick={onSignOut}
                className="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors whitespace-nowrap shrink-0"
                title={
                  isAdmin
                    ? 'Tài khoản Quản trị viên — Nhấn để đăng xuất'
                    : isGuest
                      ? 'Tài khoản Khách (chỉ xem & nghe kho âm thanh) — Nhấn để thoát'
                      : 'Tài khoản Người dùng — Nhấn để đăng xuất'
                }
              >
                <span className="max-w-[115px] sm:max-w-[150px] truncate">
                  {displayName} ({isAdmin ? 'Admin' : isGuest ? 'Khách' : 'Người dùng'})
                </span>
                <LogOut className="w-3.5 h-3.5 shrink-0" />
              </button>
            ) : (
              <button
                type="button"
                onClick={onOpenAuth}
                className="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors whitespace-nowrap shrink-0"
              >
                <LogIn className="w-3.5 h-3.5 shrink-0" />
                <span>Đăng nhập / Đăng ký</span>
              </button>
            )}
          </div>
        </div>

        {/* Mobile Top Navigation Bar (always visible right below logo bar, matching desktop placement) */}
        <nav
          aria-label="Điều hướng chính trên di động"
          className="md:hidden border-t border-slate-100 bg-white px-3 flex items-center gap-1 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
        >
          {navItems.map((item) => (
            <button
              key={item.id}
              type="button"
              onClick={() => onNavigate(item.id)}
              title={item.locked ? 'Đăng nhập hoặc đăng ký tài khoản để sử dụng' : undefined}
              className={`inline-flex items-center gap-1 px-3 py-2.5 text-xs font-medium whitespace-nowrap shrink-0 border-b-2 transition-colors ${
                activeSection === item.id
                  ? 'text-slate-900 border-amber-700'
                  : item.locked
                    ? 'text-slate-500 border-transparent hover:text-slate-900'
                    : 'text-slate-600 border-transparent hover:text-slate-900'
              }`}
            >
              <span>{item.label}</span>
              {item.locked && (
                <Lock className="w-3 h-3 text-amber-700/80 shrink-0" aria-label="Cần đăng nhập" />
              )}
            </button>
          ))}
        </nav>
      </header>

      {/* Main Content Viewport */}
      <main className="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-8 space-y-8">
        {authError && activeSection !== 'auth' && (
          <div
            role="alert"
            className="px-4 py-3 bg-red-50 border border-red-200 text-red-900 text-sm rounded-xl flex items-center justify-between"
          >
            <span>{authError}</span>
            <button
              type="button"
              onClick={onClearAuthError}
              className="text-xs underline ml-4"
            >
              Đóng
            </button>
          </div>
        )}

        {/* Global Audio Status & Error Bar (visible on audio pages) */}
        {activeSection !== 'auth' && (
          <section
            aria-label="Trạng thái trình phát âm thanh"
            className={`border rounded-xl px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 ${
              audioErrorText
                ? 'bg-red-50 border-red-200 text-red-900'
                : isPlaying
                  ? 'bg-amber-50/70 border-amber-300 text-slate-900'
                  : 'bg-white border-slate-200 text-slate-700'
            }`}
          >
            <div role="status" aria-live="polite" className="flex items-center gap-2.5 text-sm min-w-0">
              {audioErrorText ? (
                <AlertCircle className="w-4 h-4 text-red-700 shrink-0" />
              ) : (
                <Volume2
                  className={`w-4 h-4 shrink-0 ${isPlaying ? 'text-amber-700' : 'text-slate-400'}`}
                />
              )}
              <span className="truncate font-medium">
                {audioErrorText || audioStatusText}
              </span>
            </div>

            <div className="flex items-center gap-2 shrink-0">
              {isPlaying && (
                <button
                  type="button"
                  onClick={onStopPlayback}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 whitespace-nowrap"
                >
                  <Square className="w-3.5 h-3.5" />
                  Dừng phát
                </button>
              )}
              <button
                type="button"
                onClick={onTriggerBrokenAudioCheck}
                className="px-3 py-1.5 text-xs font-medium bg-white border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-100 whitespace-nowrap"
                title="Thử phát một đường dẫn lỗi để kiểm tra thông báo lỗi audio.onerror"
              >
                Kiểm tra lỗi tệp
              </button>
            </div>
          </section>
        )}

        {children}
      </main>

      {/* Quiet Footer (secondary links only; primary navigation always stays at the top on both desktop and mobile) */}
      <footer className="border-t border-slate-200 bg-white mt-12">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 py-5 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
          <div className="flex items-center gap-2">
            <BrandLogo size={20} />
            <span className="font-medium text-slate-700">Âm Sắc Studio</span>
            <span aria-hidden="true">·</span>
            <span>Kho âm thanh nhạc cụ chuẩn âm học &amp; nhận diện giai điệu AI</span>
          </div>
          <div className="flex items-center gap-4">
            <a
              href="/embed/demo-host.html"
              target="_blank"
              rel="noreferrer"
              className="hover:text-slate-900"
            >
              Trình nhúng
            </a>
            {isAdmin && (
              <button
                type="button"
                onClick={() => onNavigate('admin')}
                className="font-medium text-amber-800 hover:text-amber-900"
              >
                Quản trị
              </button>
            )}
          </div>
        </div>
      </footer>
    </div>
  );
}
