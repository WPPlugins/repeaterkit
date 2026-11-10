# Changelog

All notable changes to RepeaterKit are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-10-29

### Added
- Canonical field type `repeaterkit_repeater` for Advanced Custom Fields (ACF) and Secure Custom Fields (SCF).
- Three presentation layouts: Table, Block, and Row layouts.
- In-admin Subfields Builder within the ACF Field Group editor.
- High-performance Single-Meta database persistence model.
- 19 supported subfield types: Text, Textarea, Number, Email, URL, True/False, Select, Checkbox, Radio, Color Picker, Date Picker, Image, File (wp.media), WYSIWYG Editor (TinyMCE), Time Picker, Date-Time Picker, Range, Button Group, and Link.
- WCAG 2.2 Level AA accessibility compliance with live screen reader announcements via `wp.a11y.speak()`.
- Keyboard-operable row reordering with "Move up" and "Move down" actions.
- Drag-and-drop row reordering using jQuery UI Sortable with TinyMCE unmount/remount protection.
- Per-field JSON export and import for editor row data with nonce and capability checks.
- Public template API: `rpk_have_rows()`, `rpk_the_row()`, `rpk_get_sub_field()`, `rpk_the_sub_field()`, `rpk_get_rows()`, and `rpk_get_row_count()`.
- Server-side validation with targeted error mapping on subfield inputs.
- Robust data recovery safely handling malformed, serialized, or legacy data without fatal errors.
- Comprehensive automated test suite for PHP and JavaScript.
