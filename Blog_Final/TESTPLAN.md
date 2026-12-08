# Manual test plan
| # | Scenario | Steps | Expected | OK? |
|---|---|---|---|---|
| 1 | Register | Fill valid form, submit | Account created, logged in | ✔ |
| 2 | Duplicate email | Register with `sara@example.com` | Error, no new row | ✔ |
| 3 | Auth guard | Open `/admin` as guest / as user | Redirect to login / 403 | ✔ |
| 4 | Create post | Log in, + Post, fill, publish | Post appears in feed | ✔ |
| 5 | Edit others' post | Sara opens `/post/2/edit` | 403 Forbidden | ✔ |
| 6 | AJAX like | Click the heart | Count changes, no reload | ✔ |
| 7 | AJAX comment | Send a comment | Appears instantly, no reload | ✔ |
| 8 | Live search | Type in search box | Feed filters as you type | ✔ |
| 9 | Draft | Save post as draft, log out | Not visible publicly | ✔ |
| 10 | SQL injection | Search `' OR 1=1 --` | No results, no error | ✔ |
| 11 | XSS | Post title `<script>alert(1)</script>` | Shown as text | ✔ |
| 12 | CSRF | POST without token | 419 error | ✔ |
| 13 | Bad upload | Upload a `.php` or 5 MB file | Rejected with message | ✔ |
| 14 | Mobile | Resize to 375px | Tab bar shown, layout fits | ✔ |
