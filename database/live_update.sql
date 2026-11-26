-- LIVE DATABASE UPDATE: adds products 13-22 and real photos for all 22 products. Import this ONE file in phpMyAdmin. Safe to run twice.
INSERT IGNORE INTO products (id, shop_id, category_id, name, description, price, stock, is_available, is_featured, status, created_at) VALUES
 (13, 2, 2, 'Mount Kenya at Dawn - Acrylic on Canvas', 'First light over Mount Kenya, painted in warm ochres and deep forest greens. Framed-ready canvas, 60 x 80 cm, signed on the back.', 8500, 3, 1, 1, 'approved', NOW() - INTERVAL 9 DAY),
 (14, 2, 2, 'Kitenge Rhythm - Abstract Canvas', 'A bold abstract inspired by kitenge cloth patterns. Acrylic on stretched canvas, 50 x 70 cm. Ready to hang.', 6200, 4, 1, 0, 'approved', NOW() - INTERVAL 8 DAY),
 (15, 2, 3, 'Olive Wood Salad Servers (Pair)', 'A pair of hand-carved olive wood salad servers, sanded smooth and finished with food-safe oil. No two pairs are the same.', 1600, 20, 1, 0, 'approved', NOW() - INTERVAL 7 DAY),
 (16, 2, 5, 'Nairobi Nights - Lo-fi Beat Pack', 'Twelve original lo-fi and Afro-fusion beats, delivered as a download link by email after payment is confirmed.', 900, 99, 1, 0, 'approved', NOW() - INTERVAL 6 DAY),
 (17, 3, 5, 'Mama Africa - Digital Illustration Print', 'A geometric portrait illustration. Sold as a high-resolution file for printing up to A2, delivered after payment is confirmed.', 1300, 99, 1, 1, 'approved', NOW() - INTERVAL 5 DAY),
 (18, 1, 6, 'Calabash Serving Bowl', 'A dried calabash hand-polished and decorated with burnt patterns. Beautiful as a fruit bowl or centrepiece, about 30 cm wide.', 1900, 10, 1, 0, 'approved', NOW() - INTERVAL 5 DAY),
 (19, 1, 6, 'Terracotta Decor Pot', 'A hand-thrown terracotta pot with a painted geometric band. Suitable for indoor plants, about 25 cm tall.', 2300, 7, 1, 0, 'approved', NOW() - INTERVAL 4 DAY),
 (20, 3, 7, 'Soapstone Keyring Set (3)', 'Three hand-carved Kisii soapstone keyrings in assorted colours. Small, light and a lovely gift.', 750, 40, 1, 0, 'approved', NOW() - INTERVAL 3 DAY),
 (21, 3, 7, 'Recycled Paper Notebook', 'A handmade A5 notebook with a cloth-bound cover and recycled paper pages. 120 pages, lined.', 650, 35, 1, 0, 'approved', NOW() - INTERVAL 2 DAY),
 (22, 1, 7, 'Hand-poured Soy Candle', 'A hand-poured soy wax candle in a terracotta-glazed jar, lightly scented with Kenyan coffee and vanilla. Burns for about 40 hours.', 900, 30, 1, 0, 'approved', NOW() - INTERVAL 1 DAY);

INSERT INTO product_images (product_id, filename, is_primary)
SELECT v.pid, v.fn, 1 FROM (
 SELECT 13 AS pid, 'demo-sunrise.svg' AS fn UNION ALL SELECT 14, 'demo-abstract.svg' UNION ALL SELECT 15, 'demo-spoons.svg'
 UNION ALL SELECT 16, 'demo-beatcover.svg' UNION ALL SELECT 17, 'demo-portrait.svg' UNION ALL SELECT 18, 'demo-calabash.svg'
 UNION ALL SELECT 19, 'demo-pot.svg' UNION ALL SELECT 20, 'demo-keyrings.svg' UNION ALL SELECT 21, 'demo-notebook.svg' UNION ALL SELECT 22, 'demo-candle.svg'
) v WHERE EXISTS (SELECT 1 FROM products p WHERE p.id = v.pid)
  AND NOT EXISTS (SELECT 1 FROM product_images i WHERE i.product_id = v.pid);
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
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1646983830167-e34652b43bef?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 4 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1784944628555-c62ea5df7157?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 5 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1605947919292-7b62afb5e0b8?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 8 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1483412033650-1015ddeb83d1?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 10 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1707944145479-12755f0434d8?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 12 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1646159755791-54e741749028?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 13 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1544733422-251e532ca221?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 14 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 16 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1741805190372-26d5e8130aae?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 17 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1651589822716-2bb531112b8a?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 18 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1680487020685-df7e25e2c57a?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 20 AND is_primary = 1;
UPDATE product_images SET filename = 'https://images.unsplash.com/photo-1603188389888-7b80bd0a7e3e?auto=format&fit=crop&w=800&h=1000&q=80' WHERE product_id = 21 AND is_primary = 1;
