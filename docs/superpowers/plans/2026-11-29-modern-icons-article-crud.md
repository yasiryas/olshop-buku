# Modern Icons + Article CRUD Check

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans or superpowers:subagent-driven-development.

**Goal:** Use existing Font Awesome 6 icons consistently with Tailwind, fix inappropriate icons, and verify article CRUD/frontend publishing.

**Architecture:** Keep Blade + Tailwind 3.4 + local Font Awesome Free 6.4. No new icon package. Replace broken/custom icons with semantic FA6 classes; use `aria-hidden="true"` for decorative icons.

**Tech Stack:** Laravel Blade, Tailwind CSS 3.4, Font Awesome Free 6.4, PHPUnit.

**Spec:** Conversation approval: Option 1, existing FA6; preserve current uncommitted article changes.

## Global Constraints

- No new dependencies.
- One icon family per surface.
- Tailwind classes style icons (`text-*`, `text-red-600`, `mr-*`, `w-*`, `h-*`); FA sizing uses `font-size`.
- Decorative icons get `aria-hidden="true"`.
- Do not overwrite existing user changes in `ArticleController`, article forms, dashboard, `RoleAccessTest`, or `ArticleCrudFrontendTest`.
- Current article tests pass: `php artisan test` = 69 passed, 287 assertions.

## Review Focus

- 403 page without FA CSS would render blank icon; test CSS link + icon class.
- Staff action icons confused; test active `Nonaktifkan` = `fa-ban`, inactive `Aktifkan` = `fa-circle-check`, modern `fa-solid`, `aria-hidden`.
- Article not appearing in frontend; test published flag + `published_at` + `is_published` handling.
- Undefined `$article` in notification; test notification path receives created article.
- Broken `is_published` checkbox; test checked submits `is_published=1`, unchecked omits it.
- Existing user work; test diff preserves it.

---

### Task 1: 403 access-denied icon

**Files:**
- Create: `tests/Feature/IconSystemTest.php`
- Modify: `resources/views/errors/403.blade.php`

**Interfaces:** Blade route `errors.403`, class `fa-solid fa-shield-halved`, CSS `assets/fontawesome/css/all.min.css`.

- [ ] Write failing test `test_403_uses_font_awesome_shield_without_custom_svg`.
- [ ] Run `php artisan test tests/Feature/IconSystemTest.php --filter=test_403_uses_font_awesome_shield_without_custom_svg`.
- [ ] Add FA CSS link; replace custom SVG with `<i class="fa-solid fa-shield-halved text-2xl text-red-600" aria-hidden="true"></i>`.
- [ ] Re-run test; expect PASS.

### Task 2: staff action icons

**Files:**
- Modify: `tests/Feature/IconSystemTest.php`
- Modify: `resources/views/admin/partials/staff_list.blade.php`

**Interfaces:** `is_active=true` action `Nonaktifkan` -> `fa-ban`; `is_active=false` action `Aktifkan` -> `fa-circle-check`; `fa-solid`; `aria-hidden="true"`. Preserve action semantics.

- [ ] Write failing test `test_staff_action_icons_use_clear_font_awesome_icons`.
- [ ] Run test; expect FAIL on `fas` / missing `fa-solid`, `aria-hidden`, FA6 names.
- [ ] Replace `fas` with `fa-solid`; `fa-exclamation-triangle` with `fa-triangle-exclamation`; preserve `fa-ban`/`fa-circle-check` action ternary; `aria-hidden="true"`.
- [ ] Re-run test; expect PASS.

### Task 3: article CRUD verification

**Files:** no changes unless a test fails.

- [ ] Run `php artisan test tests/Feature/ArticleCrudFrontendTest.php`.
- [ ] Verify original root cause against `git show HEAD:app/Http/Controllers/ArticleController.php`.
- [ ] Run `php artisan test`; expect all tests pass.
- [ ] Run `npm run build`; expect Vite build success.
- [ ] `php -l app/Http/Controllers/ArticleController.php`.
- [ ] `git diff --check`.
