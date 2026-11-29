import './globals.css';

export const metadata = { title: 'Blaze231 Certificate Generator', description: 'Create professional certificates in minutes.' };

export default function RootLayout({ children }) {
  return (
    <html lang="en">
      <head>
        <link rel="stylesheet" href="/certificate.css" />
        <link rel="stylesheet" href="/app.css" />
      </head>
      <body>{children}</body>
    </html>
  );
}
