# Blaze231 Certificate Generator

A full-stack certificate generator built with Next.js (frontend) and Node.js/Express (backend), deployed on Vercel and Render. It includes 65 distinct HTML/CSS certificate designs, quick and custom creation, A4 PDF downloads, PNG exports, unique verification IDs, auto-generated QR codes, and an administrator dashboard.

## Live URLs

- **Frontend**: https://fallah-francis.vercel.app
- **API**: https://blaze231-api.onrender.com

## Architecture

| Layer | Technology | Host |
|---|---|---|
| Frontend | Next.js 14 (App Router) | Vercel |
| Backend API | Node.js + Express | Render (free) |
| Database | PostgreSQL | Render (free) |

## Features

- Browse 65 certificate designs across 6 collections including Wedding & Romance
- Quick generate or fully customize colors, fonts, logo, and signature
- Auto-generated unique certificate ID (e.g. `B231-AB12CD34EF`)
- Auto-generated QR code on every certificate linking to the verification page
- Download as A4 PDF or PNG
- Verify any certificate by ID or by scanning the QR code at `/verify`
- Administrator dashboard to manage certificates, templates, and user roles

## Run Locally

### Backend

```bash
cd backend
cp .env.example .env
# Fill in DATABASE_URL, SESSION_SECRET, FRONTEND_URL in .env
npm install
node src/index.js
```

### Frontend

```bash
cd frontend
cp .env.example .env.local
# Set NEXT_PUBLIC_API_URL=http://localhost:4000 in .env.local
npm install
npm run dev
```

## Deploy

### Render (Backend + Database)

1. Push to GitHub
2. Go to https://render.com → New → Blueprint → connect `id-card` repo
3. Render reads `render.yaml` and creates a free PostgreSQL DB and free web service
4. Set `FRONTEND_URL` env var to your Vercel URL after frontend deploy

### Vercel (Frontend)

1. Go to https://vercel.com → New Project → import `id-card` repo
2. Set Root Directory to `frontend`
3. Add env var: `NEXT_PUBLIC_API_URL` = your Render API URL
4. Deploy

## Create First Admin

Since the free Render plan has no shell access, use the one-time setup endpoint or add a temporary script. From a local machine with `DATABASE_URL` set:

```bash
cd backend
node create-admin.js
```

## Certificate Verification

Every issued certificate includes:
- A unique **Certificate ID** (e.g. `B231-AB12CD34EF`)
- A **QR code** that links directly to `https://fallah-francis.vercel.app/verify?id=B231-AB12CD34EF`

Anyone can verify a certificate by:
1. Visiting `/verify` and entering the certificate ID, or
2. Scanning the QR code printed on the certificate

## Security

- Prepared PostgreSQL statements (no SQL injection)
- bcrypt password hashing
- Session hardening with `connect-pg-simple`
- CSRF-safe API (credentials: include + CORS origin lock)
- Role-based admin access
- Image MIME and size validation on uploads

## Configuration

| Variable | Description | Default |
|---|---|---|
| `DATABASE_URL` | PostgreSQL connection string | — |
| `SESSION_SECRET` | Express session secret | — |
| `FRONTEND_URL` | Vercel frontend URL for QR codes and CORS | `http://localhost:3000` |
| `NODE_ENV` | Set to `production` on Render | `development` |
| `NEXT_PUBLIC_API_URL` | Render API URL for frontend | `http://localhost:4000` |
