SELECT id, token, name, email, phone, notes, quote, total, created_at, (original_quote IS NOT NULL) AS has_original
FROM {TABLE}
WHERE deleted_at IS NULL
ORDER BY created_at DESC, id DESC
