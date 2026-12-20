import type { SampleComment } from '../types.ts';

/**
 * CommentModel (src/Models/CommentModel.ts)
 * Computes ratings and filters reviews strictly from real submitted comments (no fake seeds).
 */
export class CommentModel {
  static filterApprovedForSample(comments: SampleComment[], sampleId: string): SampleComment[] {
    return comments.filter(
      (c) => c.sampleId === sampleId && c.status === 'approved' && !c.id.startsWith('cmt-seed-')
    );
  }

  static computeRatingStats(
    comments: SampleComment[],
    sampleId: string
  ): { count: number; sum: number; averageLabel: string } {
    const list = CommentModel.filterApprovedForSample(comments, sampleId);
    const count = list.length;
    const sum = list.reduce((acc, c) => acc + c.rating, 0);
    return {
      count,
      sum,
      averageLabel: count > 0 ? (sum / count).toFixed(1) : '0.0',
    };
  }
}
