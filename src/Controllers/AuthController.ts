import {
  createUserWithEmailAndPassword,
  sendEmailVerification,
  sendPasswordResetEmail,
  signInAnonymously,
  signInWithEmailAndPassword,
  signInWithPopup,
  signOut,
  updateProfile,
} from 'firebase/auth';
import { auth, githubProvider, googleProvider, mapAuthError } from '../lib/firebase.ts';

/**
 * AuthController (src/Controllers/AuthController.ts)
 * Encapsulates multi-provider Firebase Authentication actions and Vietnamese error translation.
 */
export class AuthController {
  static async loginWithEmail(email: string, password: string): Promise<void> {
    try {
      await signInWithEmailAndPassword(auth, email, password);
    } catch (err) {
      throw new Error(mapAuthError(err, 'Email/Password'));
    }
  }

  static async registerWithEmail(params: {
    displayName: string;
    email: string;
    password: string;
  }): Promise<void> {
    try {
      const cred = await createUserWithEmailAndPassword(auth, params.email, params.password);
      await updateProfile(cred.user, { displayName: params.displayName }).catch(() => {});
      await sendEmailVerification(cred.user).catch(() => {});
    } catch (err) {
      throw new Error(mapAuthError(err, 'Email/Password'));
    }
  }

  static async sendPasswordReset(email: string): Promise<void> {
    try {
      await sendPasswordResetEmail(auth, email);
    } catch (err) {
      throw new Error(mapAuthError(err, 'Email/Password'));
    }
  }

  static async signInWithGoogle(): Promise<void> {
    try {
      await signInWithPopup(auth, googleProvider);
    } catch (err) {
      throw new Error(mapAuthError(err, 'Google'));
    }
  }

  static async signInWithGithub(): Promise<void> {
    try {
      await signInWithPopup(auth, githubProvider);
    } catch (err) {
      throw new Error(mapAuthError(err, 'GitHub'));
    }
  }

  static async signInAsGuest(): Promise<void> {
    try {
      await signInAnonymously(auth);
    } catch (err) {
      throw new Error(mapAuthError(err, 'Anonymous'));
    }
  }

  static async logout(): Promise<void> {
    await signOut(auth);
  }
}
