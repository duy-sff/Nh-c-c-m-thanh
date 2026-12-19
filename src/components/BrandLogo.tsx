import type { InstrumentFamily } from '../types.ts';

export function BrandLogo({ size = 32 }: { size?: number }) {
  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 40 40"
      fill="none"
      xmlns="http://www.w3.org/2000/svg"
      aria-hidden="true"
      className="shrink-0"
    >
      <rect width="40" height="40" rx="10" fill="#0F172A" />
      <circle cx="20" cy="20" r="14" stroke="#334155" strokeWidth="1.2" />
      <path
        d="M11 23V17M15.5 27V13M20 24V16M24.5 28V12M29 22V18"
        stroke="#F59E0B"
        strokeWidth="2.4"
        strokeLinecap="round"
      />
      <circle cx="24.5" cy="11.5" r="2.2" fill="#FEF3C7" />
    </svg>
  );
}

export function InstrumentEmblem({
  family,
  className = 'w-5 h-5',
}: {
  family: InstrumentFamily;
  className?: string;
}) {
  if (family === 'Dây') {
    return (
      <svg viewBox="0 0 24 24" fill="none" className={className} aria-hidden="true">
        <path
          d="M18.5 3.5L20.5 5.5M16 6L19 3M7.5 11.5C5.5 13.5 5 16.5 7 18.5C9 20.5 12 20 14 18C15.5 16.5 15.5 14 14.5 12.5L19 8L16 5L11.5 9.5C10 8.5 8.5 10.5 7.5 11.5Z"
          stroke="currentColor"
          strokeWidth="1.8"
          strokeLinecap="round"
          strokeLinejoin="round"
        />
        <circle cx="10.5" cy="14.5" r="1.3" fill="currentColor" />
      </svg>
    );
  }
  if (family === 'Phím') {
    return (
      <svg viewBox="0 0 24 24" fill="none" className={className} aria-hidden="true">
        <rect
          x="3"
          y="5"
          width="18"
          height="14"
          rx="2"
          stroke="currentColor"
          strokeWidth="1.8"
        />
        <path
          d="M7.5 5V13M12 5V13M16.5 5V13M9.75 13V19M14.25 13V19"
          stroke="currentColor"
          strokeWidth="1.6"
          strokeLinecap="round"
        />
      </svg>
    );
  }
  if (family === 'Hơi') {
    return (
      <svg viewBox="0 0 24 24" fill="none" className={className} aria-hidden="true">
        <path
          d="M3 14H15L20 17V7L15 10H3V14Z"
          stroke="currentColor"
          strokeWidth="1.8"
          strokeLinejoin="round"
        />
        <path d="M7 10V7M10 10V7M13 10V7" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" />
      </svg>
    );
  }
  if (family === 'Gõ') {
    return (
      <svg viewBox="0 0 24 24" fill="none" className={className} aria-hidden="true">
        <ellipse cx="12" cy="8" rx="8" ry="3.5" stroke="currentColor" strokeWidth="1.8" />
        <path
          d="M4 8V16C4 17.933 7.582 19.5 12 19.5C16.418 19.5 20 17.933 20 16V8"
          stroke="currentColor"
          strokeWidth="1.8"
        />
        <path d="M8 11.2V19M16 11.2V19" stroke="currentColor" strokeWidth="1.4" />
      </svg>
    );
  }
  return (
    <svg viewBox="0 0 24 24" fill="none" className={className} aria-hidden="true">
      <path
        d="M3 16L21 8M4 19L22 11M7 14.2L9 16.8M11.5 12.2L13.5 14.8M16 10.2L18 12.8"
        stroke="currentColor"
        strokeWidth="1.8"
        strokeLinecap="round"
      />
    </svg>
  );
}
