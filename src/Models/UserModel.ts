import type { UserProfile } from '../types.ts';

/**
 * UserModel (src/Models/UserModel.ts)
 * Pure helpers for resolving user display labels and role checks.
 */
export class UserModel {
  static resolveDisplayName(params: {
    pendingName?: string;
    profileName?: string;
    authDisplayName?: string | null;
    email?: string | null;
    isAnonymous?: boolean;
  }): string {
    if (params.pendingName?.trim()) return params.pendingName.trim();
    if (params.profileName?.trim()) return params.profileName.trim();
    if (params.authDisplayName?.trim()) return params.authDisplayName.trim();
    if (params.isAnonymous) return 'Khách trải nghiệm';
    const localPart = params.email?.split('@')[0]?.trim();
    return localPart || 'Thành viên';
  }

  static isAdminAccount(params: {
    profile: UserProfile | null;
    email?: string | null;
    emailVerified?: boolean;
    bootstrappedAdminEmail: string;
  }): boolean {
    if (params.profile?.role === 'admin') return true;
    return Boolean(
      params.email === params.bootstrappedAdminEmail && params.emailVerified === true
    );
  }
}
