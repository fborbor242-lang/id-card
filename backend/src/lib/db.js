const { Pool } = require('pg');

const pool = new Pool({ connectionString: process.env.DATABASE_URL, ssl: { rejectUnauthorized: false } });

const TEMPLATES = (() => {
  const groups = {
    'Classic and Elegant': ['Classic Gold Certificate','Royal Blue Certificate','Elegant White Certificate','Traditional Academic Certificate','Gold Frame Certificate','Navy and Gold Certificate','Silver Excellence Certificate','Royal Purple Certificate','Vintage Academic Certificate','Classic Formal Certificate'],
    'Modern and Minimalist': ['Modern Blue Certificate','Minimal White Certificate','Corporate Gray Certificate','Modern Geometric Certificate','Clean Professional Certificate','Contemporary Green Certificate','Modern Black and White Certificate','Minimalist Gold Certificate','Modern Gradient Certificate','Creative Typography Certificate'],
    'Premium and Luxury': ['Premium Black and Gold Certificate','Luxury Royal Certificate','Platinum Excellence Certificate','Elegant Black Certificate','Gold Ornament Certificate','Diamond Achievement Certificate','Royal Burgundy Certificate','Luxury Emerald Certificate','Premium Silver Certificate','Executive Recognition Certificate'],
    'Academic and Educational': ['Academic Graduation Certificate','Course Completion Certificate','Professional Training Certificate','Educational Achievement Certificate','University Style Certificate','Student Excellence Certificate','Academic Participation Certificate','Research Achievement Certificate','Skills Development Certificate','Technical Training Certificate'],
    'Creative and Special Recognition': ['Creative Appreciation Certificate','Employee of the Month Certificate','Outstanding Performance Certificate','Certificate of Participation','Certificate of Recognition','Volunteer Appreciation Certificate','Leadership Excellence Certificate','Innovation Achievement Certificate','Special Honour Certificate','Professional Achievement Certificate'],
    'Wedding and Romance': ['Classic Wedding Celebration Certificate','Blush Rose Wedding Certificate','Ivory Lace Wedding Certificate','Botanical Garden Wedding Certificate','Sage and Eucalyptus Wedding Certificate','Champagne Gold Wedding Certificate','Rustic Floral Wedding Certificate','Modern Minimal Wedding Certificate','Vintage Romance Wedding Certificate','Royal Burgundy Wedding Certificate','Lavender Garden Wedding Certificate','Dusty Blue Wedding Certificate','Rose Gold Wedding Certificate','Pearl White Wedding Certificate','Golden Anniversary Wedding Certificate','Luxury Grand Wedding Certificate','Floral Garden Wedding Certificate','Minimalist Vow Certificate','Afro Heritage Wedding Certificate','Modern Love Wedding Certificate'],
  };
  const palettes = [
    ['#fffdf7','#b48a3c','#162744','#263750','#c19a55'],['#f8fbff','#224c7c','#16375d','#263b52','#d2ad63'],['#ffffff','#b7a16d','#243247','#485366','#aa8c4f'],['#fffef9','#876b37','#382f24','#514a40','#b89b5e'],['#fffdf5','#c29d4b','#172b48','#344257','#b78c3b'],['#fbfcff','#344f72','#152740','#35455a','#b49a67'],['#fcfcfc','#8e949d','#28303a','#4b5057','#a8abb0'],['#fffdfb','#73558e','#352544','#51415e','#b7a1cc'],['#fbf8ef','#96774b','#302b24','#51493c','#a98b59'],['#fffefa','#8b734c','#1d2938','#384354','#c5a35b'],
    ['#fbfdff','#2875b9','#16395a','#344b60','#69a9d8'],['#ffffff','#46596d','#202c38','#505a65','#93a3b2'],['#fafafa','#66727f','#26313b','#46515c','#adb5bc'],['#f7fbff','#3e81ae','#17364c','#334b5c','#72a6c4'],['#fffefa','#427b68','#203b32','#45584f','#82a995'],['#ffffff','#252b33','#15191f','#3e434a','#8c939b'],['#fffdfa','#b08b45','#28303b','#4a5058','#c5a763'],['#fafcff','#7563a9','#302752','#514a69','#9c8acb'],['#101318','#d1ad61','#f8edcf','#ece1c6','#e3bd68'],['#11131b','#bca267','#faf3df','#e5dcc6','#d5b65e'],
    ['#f8f8f6','#a8a99e','#292d30','#4a4b49','#c1c2b9'],['#131519','#c49b4e','#f5eddc','#e8dfcc','#dcba6a'],['#fffdf7','#a9823b','#382d1f','#594c3a','#c2a15d'],['#fffefb','#b8a36e','#34343a','#55545a','#c0ad7b'],['#191719','#d0ae62','#fff4da','#e8dcc3','#e2c073'],['#fffdf7','#b89447','#2d2b37','#514c59','#c5a764'],['#fffaf7','#863e4b','#42232c','#65404a','#c08b88'],['#f7fcf8','#39735c','#183a2c','#3f584c','#82a18d'],['#fbfbfa','#9b9d9a','#333638','#55595a','#c4c6c3'],['#fffefa','#987b49','#273342','#475260','#c2a25f'],
    ['#fffefa','#997d43','#272a34','#4b4d55','#b59a5b'],['#fffdf7','#365c83','#1b3450','#3b4e62','#a9915e'],['#fbfdff','#4d79a2','#1e3549','#405365','#8ca8c1'],['#f9fcff','#3c6c92','#1e3448','#435566','#8cacbf'],['#fffdf5','#a28543','#322f23','#555044','#bca66c'],['#fffefa','#607a62','#283b2a','#4a5749','#a1aa87'],['#fcfbf7','#a68d4d','#34301f','#57513c','#c2ae70'],['#fffefa','#456e87','#203848','#415767','#96b2c1'],['#fbfcff','#5f7798','#26374d','#455367','#b3bdd0'],['#fffdf7','#59765c','#2e3b2d','#505c4e','#9db08e'],
    ['#f8fbfd','#3c7187','#1c3641','#405561','#83aaba'],['#fffaf8','#bf7e68','#49302a','#65473f','#d8a38e'],['#fffdf7','#b18b40','#2a2a27','#50504a','#c6a85e'],['#fffdf9','#976c3b','#302b25','#51483e','#c09a5a'],['#fffefa','#4e7892','#213747','#455969','#94b3c5'],['#fffdf7','#988044','#283244','#4c5360','#c0a76a'],['#fffdf9','#6c8b69','#293d2d','#4b5c4c','#9bb69b'],['#fffefa','#4b806c','#1e3d31','#42594f','#88ae99'],['#fffdf6','#aa8441','#33291e','#594a3a','#c0a05a'],['#fffdf8','#9b7242','#30302c','#53514a','#c4a16a'],
    ['#fff9f7','#c4788a','#5c3340','#7a4f59','#e8b4ba'],['#fdf8ef','#c9a86c','#4a3a20','#6b5a3a','#e8d4a0'],['#f4f9f4','#7aab7a','#2a4a2a','#4a6a4a','#b8d4b8'],['#f0f5fc','#7a9ecc','#1e3a62','#3a5278','#b0c8e8'],['#fdf5f8','#c47a8a','#5a2838','#784858','#e8b0bc'],['#fcf8ff','#9e80c4','#3a2850','#5a4870','#d4b8f0'],['#fff8f0','#cc8858','#5a3020','#7a5040','#f0b880'],['#f8fcf4','#5a8a5a','#1e3a1e','#3a5a3a','#a8cc98'],['#fff5f7','#cc8898','#5a2030','#785060','#f0b8c0'],['#f5f8fc','#7a90b8','#1e2e52','#3a4868','#b0c0e0'],
    ['#fdf8f8','#c0909a','#50303a','#705060','#e8c0c8'],['#f4f8f0','#7a9870','#283822','#486040','#b0c8a8'],['#fcf6ff','#b888c8','#4a2858','#6a4878','#e0b8f0'],['#fdf8f0','#c8a870','#4a3818','#6a5838','#e8d4a0'],['#f0fbfc','#70a8b8','#1e4858','#386878','#a8d8e8'],
    // 5 new wedding designs (IDs 66-70) - luxury, floral, minimalist, afro, modern
    ['#1a1218','#d4a84b','#f8edd8','#e8d8b8','#f0c060'],['#fff5f8','#e8b4c4','#5a1830','#8a4860','#f8d4e0'],['#fafafa','#c8c0b8','#282420','#484440','#e8e0d8'],['#2a1808','#c88040','#f8e8d0','#e8c8a0','#e09040'],['#f0f4ff','#4060c8','#101840','#303870','#8098e8'],
  ];
  const layouts = ['centered','sidebar','top-band','split','arch','corners','seal','diagonal','editorial','double'];
  const frames = ['double','corners','stripe','inset','minimal'];
  const ornaments = ['laurel','rays','rosette','diamond','stars','ribbon','arch','dots','medallion','lines'];
  const styleFamilies = ['classic','modern','luxury','academic','recognition','wedding'];
  const fonts = ['Georgia','Arial','Palatino Linotype','Georgia','Trebuchet MS','Palatino Linotype'];
  const portraitIds = [4,8,17,24,31,33,38,42,47,49,52,57,62,67,70];

  // Hand-crafted overrides for wedding templates — give each a distinct identity
  const weddingOverrides = {
    51: { layout:'centered', frame:'double',   ornament:'rosette' },
    52: { layout:'arch',     frame:'inset',    ornament:'ribbon'  },
    53: { layout:'corners',  frame:'corners',  ornament:'lines'   },
    54: { layout:'centered', frame:'minimal',  ornament:'arch'    },
    55: { layout:'editorial',frame:'stripe',   ornament:'laurel'  },
    56: { layout:'arch',     frame:'corners',  ornament:'laurel'  },
    57: { layout:'top-band', frame:'double',   ornament:'dots'    },
    58: { layout:'centered', frame:'minimal',  ornament:'stars'   },
    59: { layout:'seal',     frame:'double',   ornament:'rosette' },
    60: { layout:'split',    frame:'inset',    ornament:'medallion'},
    61: { layout:'centered', frame:'stripe',   ornament:'arch'    },
    62: { layout:'diagonal', frame:'double',   ornament:'diamond' },
    63: { layout:'arch',     frame:'inset',    ornament:'ribbon'  },
    64: { layout:'sidebar',  frame:'corners',  ornament:'dots'    },
    65: { layout:'editorial',frame:'minimal',  ornament:'stars'   },
    // 5 new designs
    66: { layout:'centered', frame:'double',   ornament:'rosette' }, // Luxury Grand
    67: { layout:'arch',     frame:'inset',    ornament:'ribbon'  }, // Floral Garden (portrait)
    68: { layout:'centered', frame:'minimal',  ornament:'lines'   }, // Minimalist Vow
    69: { layout:'top-band', frame:'double',   ornament:'medallion'}, // Afro Heritage
    70: { layout:'corners',  frame:'corners',  ornament:'stars'   }, // Modern Love (portrait)
  };
  const templates = [];
  let id = 0;
  let groupIndex = 0;
  for (const [category, names] of Object.entries(groups)) {
    for (const name of names) {
      const palette = palettes[id];
      id++;
      const ov = weddingOverrides[id] || {};
      templates.push({
        id, code: `template-${String(id).padStart(2,'0')}`, name, category,
        orientation: portraitIds.includes(id) ? 'portrait' : 'landscape',
        style_family: styleFamilies[groupIndex],
        font: fonts[groupIndex],
        layout: ov.layout || layouts[((id-1)*7) % layouts.length],
        frame:  ov.frame  || frames[((id-1)*3 + Math.floor((id-1)/5)) % frames.length],
        ornament: ov.ornament || ornaments[((id-1)*7 + Math.floor((id-1)/10)) % ornaments.length],
        colors: { background: palette[0], border: palette[1], heading: palette[2], text: palette[3], accent: palette[4], name: palette[2] },
        isWedding: groupIndex === 5,
      });
    }
    groupIndex++;
  }
  return templates;
})();

async function seedTemplates(client) {
  for (const t of TEMPLATES) {
    await client.query(
      `INSERT INTO templates (template_code, template_name, category, orientation)
       VALUES ($1,$2,$3,$4) ON CONFLICT (template_code) DO NOTHING`,
      [t.code, t.name, t.category, t.orientation]
    );
  }
}

async function initDb() {
  const client = await pool.connect();
  try {
    await client.query(`
      CREATE TABLE IF NOT EXISTS users (
        id SERIAL PRIMARY KEY, name VARCHAR(190) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL DEFAULT 'user',
        created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
      );
      CREATE TABLE IF NOT EXISTS templates (
        id SERIAL PRIMARY KEY, template_code VARCHAR(50) NOT NULL UNIQUE,
        template_name VARCHAR(190) NOT NULL, category VARCHAR(100) NOT NULL,
        orientation VARCHAR(20) NOT NULL DEFAULT 'landscape', is_active BOOLEAN NOT NULL DEFAULT TRUE,
        created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
      );
      CREATE TABLE IF NOT EXISTS certificates (
        id SERIAL PRIMARY KEY, certificate_id VARCHAR(24) NOT NULL UNIQUE,
        recipient_name VARCHAR(180) NOT NULL, certificate_title VARCHAR(180) NOT NULL,
        course_name VARCHAR(180) NOT NULL, organization_name VARCHAR(180) NOT NULL,
        description TEXT, issue_date DATE NOT NULL, director_name VARCHAR(180) NOT NULL,
        template_id INTEGER NOT NULL REFERENCES templates(id),
        logo_path VARCHAR(255), signature_path VARCHAR(255),
        customization_data JSONB, qr_code TEXT,
        verification_status VARCHAR(20) NOT NULL DEFAULT 'verified',
        created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
      );
    `);
    await seedTemplates(client);
    await client.query(`ALTER TABLE certificates ADD COLUMN IF NOT EXISTS qr_code TEXT`);
    // Wedding-specific columns
    await client.query(`ALTER TABLE certificates ADD COLUMN IF NOT EXISTS certificate_type VARCHAR(30) NOT NULL DEFAULT 'standard'`);
    await client.query(`ALTER TABLE certificates ADD COLUMN IF NOT EXISTS wedding_data JSONB`);
    await client.query(`ALTER TABLE certificates ADD COLUMN IF NOT EXISTS bride_photo_path VARCHAR(255)`);
    await client.query(`ALTER TABLE certificates ADD COLUMN IF NOT EXISTS groom_photo_path VARCHAR(255)`);
    await client.query(`ALTER TABLE certificates ADD COLUMN IF NOT EXISTS background_image_path VARCHAR(255)`);
  } finally {
    client.release();
  }
}

function getTemplates() { return TEMPLATES; }
function getTemplateById(id) { return TEMPLATES.find(t => t.id === id) || null; }
function getTemplateByCode(code) { return TEMPLATES.find(t => t.code === code) || null; }

module.exports = { pool, initDb, getTemplates, getTemplateById, getTemplateByCode };
