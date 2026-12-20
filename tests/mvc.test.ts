import assert from 'node:assert/strict';
import test from 'node:test';
import { SampleRepository } from '../src/Models/SampleRepository.ts';
import { CommentModel } from '../src/Models/CommentModel.ts';
import { UserModel } from '../src/Models/UserModel.ts';
import { WebController } from '../src/Controllers/WebController.ts';
import { AudioStorageService } from '../src/Services/AudioStorageService.ts';
import type { SampleComment, SoundSample } from '../src/types.ts';

const mockSamples: SoundSample[] = [
  {
    id: 'guitar-e4',
    title: 'Guitar Acoustic E4',
    instrumentName: 'Guitar Acoustic',
    family: 'Dây',
    pitch: 'E4',
    frequencyHz: 329.63,
    durationSec: 2.5,
    audioUrl: '/api/audio/guitar-e4',
    source: 'Studio',
    license: 'CC0',
    status: 'published',
    uploaderId: 'u1',
    uploaderName: 'Tester',
    playCount: 0,
    downloadCount: 0,
    ratingSum: 0,
    ratingCount: 0,
    indexed: true,
  },
  {
    id: 'guitar-c4',
    title: 'Guitar Acoustic C4',
    instrumentName: 'Guitar Acoustic',
    family: 'Dây',
    pitch: 'C4',
    frequencyHz: 261.63,
    durationSec: 2.5,
    audioUrl: '/api/audio/guitar-c4',
    source: 'Studio',
    license: 'CC0',
    status: 'published',
    uploaderId: 'u1',
    uploaderName: 'Tester',
    playCount: 0,
    downloadCount: 0,
    ratingSum: 0,
    ratingCount: 0,
    indexed: true,
  },
  {
    id: 'piano-draft',
    title: 'Piano Draft',
    instrumentName: 'Grand Piano',
    family: 'Phím',
    pitch: 'A4',
    frequencyHz: 440,
    durationSec: 2.5,
    audioUrl: '/api/audio/piano-draft',
    source: 'Studio',
    license: 'CC0',
    status: 'pending',
    uploaderId: 'u1',
    uploaderName: 'Tester',
    playCount: 0,
    downloadCount: 0,
    ratingSum: 0,
    ratingCount: 0,
    indexed: false,
  },
];

test('SampleRepository groups published samples by instrument and sorts notes by frequency', () => {
  const published = SampleRepository.filterPublished(mockSamples, {
    searchTerm: '',
    familyFilter: 'Tất cả',
    pitchFilter: 'Tất cả',
  });
  assert.equal(published.length, 2);

  const groups = SampleRepository.groupByInstrument(published);
  assert.equal(groups.length, 1);
  assert.equal(groups[0].instrumentName, 'Guitar Acoustic');
  assert.deepEqual(
    groups[0].notes.map((n) => n.pitch),
    ['C4', 'E4']
  );
});

test('SampleRepository returns dash when there are no ratings', () => {
  assert.equal(SampleRepository.getAverageRating(0, 0), '—');
  assert.equal(SampleRepository.getAverageRating(9, 2), '4.5');
});

test('CommentModel ignores legacy seed comments and computes real averages', () => {
  const comments: SampleComment[] = [
    {
      id: 'cmt-seed-1',
      sampleId: 'guitar-c4',
      authorId: 'seed',
      authorName: 'Seed',
      rating: 5,
      qualityTag: 'Chuẩn phòng thu',
      content: 'Legacy seed',
      status: 'approved',
    },
    {
      id: 'cmt-real-1',
      sampleId: 'guitar-c4',
      authorId: 'u1',
      authorName: 'Minh',
      rating: 4,
      qualityTag: 'Rõ nét',
      content: 'Âm sạch',
      status: 'approved',
    },
    {
      id: 'cmt-real-2',
      sampleId: 'guitar-c4',
      authorId: 'u2',
      authorName: 'Lan',
      rating: 5,
      qualityTag: 'Ấm & tự nhiên',
      content: 'Rất tốt',
      status: 'approved',
    },
  ];
  const stats = CommentModel.computeRatingStats(comments, 'guitar-c4');
  assert.equal(stats.count, 2);
  assert.equal(stats.sum, 9);
  assert.equal(stats.averageLabel, '4.5');
});

test('UserModel enforces verified admin gate and resolves anonymous display name', () => {
  assert.equal(UserModel.resolveDisplayName({ isAnonymous: true }), 'Khách trải nghiệm');
  assert.equal(
    UserModel.isAdminAccount({
      profile: null,
      email: 'admin@example.com',
      emailVerified: false,
      bootstrappedAdminEmail: 'admin@example.com',
    }),
    false
  );
  assert.equal(
    UserModel.isAdminAccount({
      profile: null,
      email: 'admin@example.com',
      emailVerified: true,
      bootstrappedAdminEmail: 'admin@example.com',
    }),
    true
  );
});

test('WebController resolves auth routes and role-based navigation', () => {
  assert.deepEqual(WebController.resolveRouteFromPath('/dang-ky'), {
    section: 'auth',
    authMode: 'register',
  });
  assert.deepEqual(WebController.resolveRouteFromPath('/dang-nhap'), {
    section: 'auth',
    authMode: 'login',
  });
  const guestNav = WebController.getNavigationItems(false, false);
  assert.deepEqual(
    guestNav.map((i) => i.id),
    ['home', 'library', 'ai-search', 'compare', 'contribute']
  );
  assert.equal(guestNav.find((i) => i.id === 'library')?.locked, undefined);
  assert.equal(guestNav.find((i) => i.id === 'ai-search')?.locked, true);
  assert.equal(guestNav.find((i) => i.id === 'compare')?.locked, true);
  assert.equal(guestNav.find((i) => i.id === 'contribute')?.locked, true);

  const userNav = WebController.getNavigationItems(false, true);
  assert.deepEqual(
    userNav.map((i) => i.id),
    ['home', 'library', 'ai-search', 'compare', 'contribute']
  );
  assert.equal(userNav.every((i) => !i.locked), true);

  const adminNav = WebController.getNavigationItems(true, true).map((i) => i.id);
  assert.equal(adminNav.includes('admin'), true);
});

test('AudioStorageService appends download=1 query parameter correctly', () => {
  assert.equal(AudioStorageService.buildDownloadUrl('/api/audio/abc'), '/api/audio/abc?download=1');
  assert.equal(
    AudioStorageService.buildDownloadUrl('/api/audio/abc?freq=440'),
    '/api/audio/abc?freq=440&download=1'
  );
});
