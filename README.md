# Recipe Share – Mini Project (PHP + MySQL)

## Setup (XAMPP)
1. Start **Apache** and **MySQL** in XAMPP.
2. Copy (or link) the `recipe-share` folder to `C:\xampp\htdocs\`.
3. Fresh install: open http://localhost/phpmyadmin → **Import** → choose `database.sql` → Go.
   Existing database upgrade: run `upgrade_db.sql` in phpMyAdmin's **SQL** tab to add `ratings` and `comments` without losing data.
4. Open http://localhost/recipe-share
5. If your MySQL has a password, edit `config/db.php`.

Demo login: `asha@example.com` / `password` (also `rohan@example.com`)

## Requirements mapping
| Requirement | Where |
|---|---|
| Home, Login, Register, About/Contact | `index.php`, `login.php`, `register.php`, `about.php` |
| Profile & Change Password | `profile.php` |
| JS validation + DOM events | `assets/js/validate.js` |
| Sessions | `login.php`, `logout.php`, `includes/auth.php` |
| Cookies | "Remember me" (`login.php`), last category (`recipes.php`) |
| File handling | Image upload/delete (`includes/auth.php`) |
| MySQL, 7 related tables | `database.sql` (`users`, `categories`, `recipes`, `favorites`, `ratings`, `comments`, `contact_messages`) |
| CRUD | `add_recipe.php`, `recipes.php`, `recipe_detail.php`, `edit_recipe.php`, `delete_recipe.php` |
| Ratings & Comments | `recipe_detail.php`, `includes/auth.php` (`recipeCard`) |
| Pagination (9/page) | `recipes.php` |
| Security (CSRF, PDO, escaping) | `includes/auth.php` (`csrfField`, `verifyCsrf`, `e`), all POST forms |
| Custom 404 & Error Handling | `404.php`, `.htaccess`, `config/db.php`, `includes/auth.php` |

## Manual test checklist (existing features)
- [ ] Register (try bad email, short password, duplicate email)
- [ ] Login / wrong password / Remember me pre-fills email
- [ ] Add recipe with and without image; try a `.gif` (should be rejected)
- [ ] Edit own recipe; confirm you cannot edit someone else's
- [ ] Delete own recipe (confirm dialog)
- [ ] Favorite / unfavorite; view Favorites page
- [ ] Open a category, then revisit Recipes: "Continue browsing" link appears
- [ ] Live search on Recipes page
- [ ] Contact form saves a row in `contact_messages`
- [ ] Logout, then open `add_recipe.php` (should redirect to login)

## Manual test checklist (new features)
- [ ] **UI/UX & Mobile**: Resize browser to mobile width (<760px); verify hamburger menu toggles, cards hover cleanly, and detail/forms/tables fit without horizontal overflow.
- [ ] **Ratings**: Log in, open a recipe in `recipe_detail.php`, submit a 1–5 star rating, update it to a different star count, and verify the average rating & count update on both `recipe_detail.php` and cards on `index.php` / `recipes.php` / `favorites.php`.
- [ ] **Comments**: Post a comment (test <2 chars for client & server validation), verify it appears with author & timestamp, confirm you can delete your own comment, and confirm you do not see a Delete button on another user's comment.
- [ ] **Pagination**: Add at least 10 recipes, open `recipes.php`, verify 9 appear on Page 1, click Page 2 / Next, and verify `search` and `category` filters stay preserved across page links.
- [ ] **Profile**: Open `profile.php`, verify only your own recipes appear with Edit/Delete buttons, test wrong current password and mismatched new passwords, then change password and log back in with the new password.
- [ ] **CSRF & Validation**: Inspect any POST form and confirm `<input type="hidden" name="csrf_token">` is present; submit a tampered/missing `csrf_token` and confirm the request is rejected with a friendly error.
- [ ] **Custom 404 & Error Handling**: Visit `recipe_detail.php?id=99999` or a non-existent URL like `/recipe-share/does-not-exist` and verify the custom 404 page renders; temporarily stop MySQL in XAMPP and verify the friendly 503 database unavailable page renders instead of raw SQL errors.
