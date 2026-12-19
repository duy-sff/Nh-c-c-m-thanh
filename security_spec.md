# Security Specification & Hardening Audit

## 1. Data Invariants
1. **Role Isolation**: Regular users can only create `users/{uid}` with `role: 'user'` and cannot escalate themselves to `'admin'`. Admin privileges require either `/admins/{uid}` existence or verified bootstrapped admin email (`animelaynhs05102006@gmail.com` with `email_verified == true`).
2. **Sample Moderation Integrity**: Non-admin users may only submit new samples with `status: 'pending'` and `indexed: false` and `uploaderId == request.auth.uid`. Only admins can set `status: 'published'` or toggle `indexed`.
3. **Referential Consistency**: Comments and feedback reports must reference an existing document in `/samples/{sampleId}` (`exists(...)`).
4. **Immutable Ownership & Timestamps**: `createdAt`, `uploaderId`, `authorId`, `reporterId`, and `userId` cannot be altered after creation; `createdAt` and `updatedAt` must equal `request.time`.
5. **Query Isolation**: `allow list` rules explicitly enforce `resource.data` filters (`status == 'published'` or owner/admin ownership) so unpublished drafts, private profiles, and moderation reports cannot be scraped.

## 2. The "Dirty Dozen" Attack Payloads (All Must Return PERMISSION_DENIED)
1. **Self-Admin Escalation on User Create**: `POST /users/attacker` with `role: 'admin'`.
2. **Role Elevation on User Update**: `PATCH /users/attacker` changing `affectedKeys: ['role']` to `'admin'`.
3. **Unverified Email Admin Spoof**: Token with `email: 'animelaynhs05102006@gmail.com'` and `email_verified: false` reading `/feedback/1`.
4. **Shadow Field Injection on Sample Create**: Payload with all valid fields plus `isFeatured: true`.
5. **Direct Publish Bypass**: Non-admin creating `/samples/s1` with `status: 'published'`.
6. **Orphaned Comment**: Creating `/comments/c1` referencing nonexistent `sampleId: 'nonexistent_999'`.
7. **Rating Tampering / Out-of-Range**: Creating `/comments/c2` with `rating: 99` or `rating: 0`.
8. **Comment Impersonation**: Creating `/comments/c3` with `authorId: 'victim_uid'` different from `request.auth.uid`.
9. **ID Poisoning**: Creating `/samples/bad$id..with..chars` violating `^[a-zA-Z0-9_\-]+$`.
10. **Timestamp Spoofing**: Creating `/samples/s2` with client-forged `createdAt` != `request.time`.
11. **Scraping Pending Samples**: Non-admin querying `/samples` without `status == 'published'` (attempting to list `pending` samples of other users).
12. **Terminal Feedback Bypass**: Reporter updating `/feedback/f1` to `status: 'resolved'` (admin-only action).
