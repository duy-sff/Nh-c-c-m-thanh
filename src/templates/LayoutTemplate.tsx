import type { ReactNode } from 'react';
import { AlertCircle, LogIn, LogOut, Menu, Square, Volume2, X } from 'lucide-react';
import { BrandLogo } from '../components/BrandLogo.tsx';
import type { ActiveSection, NavItem } from '../controllers/WebController.ts';

interface LayoutTemplateProps {
  children: ReactNode;
  activeSection: ActiveSection;
  navItems: NavItem[];
  mobileMenuOpen: boolean;
  authReady: boolean;
  isSignedIn: boolean;
  isAdmin: boolean;
  displayName?: string;
  authError: string | null;
  audioErrorText: string | null;
  audioStatusText: string;
  isPlaying: boolean;
  onNavigate: (section: ActiveSection) => void;
  onToggleMobileMenu: () => void;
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
  mobileMenuOpen,
  authReady,
  isSignedIn,
  isAdmin,
  displayName,
  authError,
  audioErrorText,
  audioStatusText,
  isPlaying,
  onNavigate,
  onToggleMobileMenu,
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
        <div className="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-8">
          {/* Zone 1: Brand wordmark */}
          <a
            href="#top"
            onClick={(e) => {
              e.preventDefault();
              onNavigate('home');
            }}
            className="inline-flex items-center gap-2.5 text-lg font-bold tracking-tight text-slate-900 whitespace-nowrap shrink-0"
          >
            <BrandLogo size={30} />
            <span>Âm Sắc Studio</span>
          </a>

          {/* Zone 2: 5 concise single-line nav links (Admin visible strictly to Admin) */}
          <nav
            aria-label="Điều hướng chính"
            className="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600"
          >
            {navItems.map((item) => (
              <button
                key={item.id}
                type="button"
                onClick={() => onNavigate(item.id)}
                className={`py-1 transition-colors whitespace-nowrap shrink-0 border-b-2 ${
                  activeSection === item.id
                    ? 'text-slate-900 border-amber-700'
                    : 'border-transparent hover:text-slate-900'
                }`}
              >
                {item.label}
              </button>
            ))}
          </nav>

          {/* Zone 3: 1 primary action */}
          <div className="flex items-center gap-3 shrink-0">
            {!authReady ? (
              <span className="text-xs text-slate-400 whitespace-nowrap">Đang tải...</span>
            ) : isSignedIn ? (
              <button
                type="button"
                onClick={onSignOut}
                className="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors whitespace-nowrap shrink-0"
                title={
                  isAdmin
                    ? 'Tài khoản Quản trị viên — Nhấn để đăng xuất'
                    : 'Tài khoản Người dùng — Nhấn để đăng xuất'
                }
              >
                <span className="max-w-[150px] truncate">
                  {displayName} ({isAdmin ? 'Admin' : 'Người dùng'})
                </span>
                <LogOut className="w-3.5 h-3.5" />
              </button>
            ) : (
              <button
                type="button"
                onClick={onOpenAuth}
                className="inline-flex items-center gap-2 px-4 py-2 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800 transition-colors whitespace-nowrap shrink-0"
              >
                <LogIn className="w-3.5 h-3.5" />
                Đăng nhập / Đăng ký
              </button>
            )}

            <button
              type="button"
              onClick={onToggleMobileMenu}
              aria-label="Mở menu điều hướng"
              className="md:hidden p-2 rounded-lg text-slate-700 hover:bg-slate-100"
            >
              {mobileMenuOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
            </button>
          </div>
        </div>

        {/* Mobile Nav Drawer */}
        {mobileMenuOpen && (
          <nav
            aria-label="Điều hướng di động"
            className="md:hidden border-t border-slate-200 bg-white px-4 py-3 flex flex-wrap gap-2"
          >
            {navItems.map((item) => (
              <button
                key={item.id}
                type="button"
                onClick={() => onNavigate(item.id)}
                className={`px-3 py-2 text-xs font-medium rounded-lg whitespace-nowrap ${
                  activeSection === item.id
                    ? 'bg-slate-900 text-white'
                    : 'bg-slate-100 text-slate-700'
                }`}
              >
                {item.label}
              </button>
            ))}
          </nav>
        )}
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

      {/* Quiet Footer */}
      <footer className="border-t border-slate-200 bg-white mt-12">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
          <div className="flex items-center gap-2">
            <BrandLogo size={20} />
            <span className="font-medium text-slate-700">Âm Sắc Studio</span>
            <span aria-hidden="true">·</span>
            <span>Kho âm thanh nhạc cụ chuẩn âm học &amp; nhận diện giai điệu AI</span>
          </div>
          <div className="flex flex-wrap items-center gap-4">
            <button type="button" onClick={() => onNavigate('home')} className="hover:text-slate-900">
              Trang chủ
            </button>
            <button type="button" onClick={() => onNavigate('library')} className="hover:text-slate-900">
              Kho âm thanh
            </button>
            <button type="button" onClick={() => onNavigate('ai-search')} className="hover:text-slate-900">
              Nhận diện AI
            </button>
            <a
              href="/embed/demo-host.html"
              target="_blank"
              rel="noreferrer"
              className="hover:text-slate-900"
            >
              Trình nhúng
            </a>
            <button type="button" onClick={() => onNavigate('contribute')} className="hover:text-slate-900">
              Đóng góp
            </button>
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
