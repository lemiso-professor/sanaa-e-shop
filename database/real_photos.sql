-- Real photographs (free Unsplash licence) for 10 demo products. The rest keep their illustrations.
-- On an already-imported database run more_products.sql first, then this file. Safe to run twice.
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1743540039517-4616029166fb?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 1 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1615854430736-c9fae5a95083?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 2 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1593278684776-62f6e2dc7604?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 3 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1719169396171-65edece1112c?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 6 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1601653233006-5c9fd30eab12?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 7 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1768212565424-efa3a3852b81?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 9 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1766560360281-d3c264734a1f?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 11 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1565874167200-8c2ce07bd214?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 15 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1620293106076-ad27d651efe3?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 19 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1603905179139-db12ab535ca9?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 22 AND is_primary = 1;
