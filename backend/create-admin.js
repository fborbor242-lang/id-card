if (process.env.NODE_ENV !== 'production') require('dotenv').config();
const bcrypt = require('bcryptjs');
const readline = require('readline');
const { Pool } = require('pg');

const pool = new Pool({ connectionString: process.env.DATABASE_URL, ssl: { rejectUnauthorized: false } });

const rl = readline.createInterface({ input: process.stdin, output: process.stdout });
const ask = q => new Promise(resolve => rl.question(q, resolve));

async function main() {
  const reset = process.argv[2] === 'reset';
  const name = reset ? null : await ask('Name: ');
  const email = await ask('Email: ');
  const password = await ask('Password (min 12 chars): ');

  if (password.length < 12) { console.error('Password too short'); process.exit(1); }

  const hash = await bcrypt.hash(password, 12);
  if (reset) {
    const { rowCount } = await pool.query('UPDATE users SET password=$1 WHERE email=$2 AND role=$3', [hash, email.toLowerCase().trim(), 'admin']);
    console.log(rowCount ? 'Password reset.' : 'Admin not found.');
  } else {
    await pool.query('INSERT INTO users (name,email,password,role) VALUES ($1,$2,$3,$4) ON CONFLICT (email) DO UPDATE SET password=$3', [name, email.toLowerCase().trim(), hash, 'admin']);
    console.log('Admin created.');
  }
  rl.close();
  await pool.end();
}

main().catch(e => { console.error(e); process.exit(1); });
