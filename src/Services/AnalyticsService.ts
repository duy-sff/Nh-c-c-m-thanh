import type { AnalyticsSummary, InstrumentFamily } from '../types.ts';

/**
 * AnalyticsService (src/Services/AnalyticsService.ts)
 * Communicates with server-side telemetry endpoints for visits, plays, downloads, and AI searches.
 */
export class AnalyticsService {
  static async fetchSummary(): Promise<AnalyticsSummary | null> {
    try {
      const res = await fetch('/api/analytics/summary');
      if (!res.ok) return null;
      return (await res.json()) as AnalyticsSummary;
    } catch {
      return null;
    }
  }

  static async trackEvent(
    eventType: 'visit' | 'play' | 'download' | 'ai_search',
    family?: InstrumentFamily
  ): Promise<void> {
    try {
      await fetch('/api/analytics/track', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ eventType, family }),
      });
    } catch {
      // Non-blocking telemetry
    }
  }
}
