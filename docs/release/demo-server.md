# Demo server — barbers.athardesign.qa

The hosted demo runs on the SixPanel website **barbers**, built from the branch
`claude/wizardly-clarke-wymbol`. It uses the deploy commands saved in the panel: composer,
key, npm build, migrate, optimize.

## Deploy
1. In SixPanel, open **barbers**, then press **Deploy**. The panel fetches the branch, runs the deploy
   commands as the site account and goes live; if a step fails, it puts the old release back.
2. Check that `https://barbers.athardesign.qa/login` opens.

## Super Admin host
The console answers only on `{APP_ADMIN_SUBDOMAIN}.{APP_DOMAIN}`. `athardesign.qa` is a
different website on the same server, so give the console its own name:
1. Set `APP_ADMIN_SUBDOMAIN=barbers-admin` in the site's settings (env).
2. Add the domain `barbers-admin.athardesign.qa` to the **barbers** website, with HTTPS. This
   needs a DNS A record pointing at the server, unless a wildcard record already covers it.
3. Deploy again (or run `php artisan optimize` as the site account) so the cached config
   picks up the new subdomain.

## Demo data for wallet cards and nearby alerts (Phase 16)
Always run artisan as the site account, never as root:

```bash
runuser -u site-barbers -- bash -lc 'cd /var/www/_sites/barbers/app/backend && php artisan smartbarber:demo-wallet barbers --admin-email=admin@barbers.demo'
```

The command:
- Turns on `loyalty`, `wallet_cards` and `nearby_alerts` for the salon as Super Admin
  overrides.
- Saves the card design (Noir & Gold) for the "Buy 5, get 1 free" program.
- Turns nearby alerts on, with a 1 km zone on the first branch (08:00–23:00).
- Creates the customer **Demo Customer · +97450000016** with a card and 3 of 5 stamps.
- Prints the web card link and the desk code.
- With `--admin-email`, creates a Super Admin with a random password, shown once.

Running it again changes nothing that is already there.

## Signing in to the customer app as the demo customer
Customers sign in with a phone number and a one-time code. On the demo server, the app-review
code path gives one fixed number a fixed code:
- `OTP_REVIEW_PHONE=+97450000016`
- `OTP_REVIEW_CODE=` a 6-digit code you choose

Clear both after the demo (see `docs/release/app-stores.md`).
