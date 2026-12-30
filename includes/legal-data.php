<?php
/**
 * Content for the Legal Counsel site.
 * Phase 2 (admin backend) will move this into the database.
 */

/**
 * ATTORNEYS — intentionally empty until real, verifiable details are supplied.
 * Add one entry per attorney, e.g.:
 *
 * [
 *   'slug'      => 'jane-doe',                       // used in the URL
 *   'name'      => 'Jane Doe',
 *   'title'     => 'Partner, Trusts & Estates',
 *   'photo'     => 'assets/img/attorneys/jane-doe.jpg', // optional
 *   'office'    => 'us',                              // key from $OFFICES
 *   'practice'  => ['formation', 'estate'],           // keys from $PRACTICE_AREAS
 *   'email'     => 'jane.doe@yourfirmdomain.com',
 *   'phone'     => '+1 ...',
 *   'admissions'=> ['New York State Bar (Reg. No. ...), admitted 20..'],
 *   'education' => ['J.D., ...', 'B.A., ...'],
 *   'languages' => ['English', 'Yoruba'],
 *   'bio'       => ['First paragraph...', 'Second paragraph...'],
 * ],
 */
$ATTORNEYS = [];

/** Roles shown as "profile pending" cards while $ATTORNEYS is empty. */
$ATTORNEY_ROLES = [
    ['U.S. Trust & Estate Attorney', 'Trust drafting, state-law selection, LLCs, estate and gift tax planning.'],
    ['Nigeria Legal Practitioner',   'Trust deeds, CAMA company formation, Land Use Act consents and succession.'],
    ['Tax & Reporting Counsel',      'Foreign trust filings, FATCA/CRS and beneficiary tax in both countries.'],
    ['Digital Asset Counsel',        'Custody agreements, key-succession clauses and regulatory compliance.'],
];

$PRACTICE_AREAS = [
    'formation' => ['bank', 'Family Trust Formation',
        'We draft the trust deed: the constitution of your family\'s wealth. It names the settlor, trustees, protector and beneficiaries, and sets out how assets are managed and distributed.',
        ['Revocable living trusts and irrevocable trusts', 'Dynasty / multi-generation family trusts', 'Choice of governing law and trustee jurisdiction', 'Protector, trust committee and family council clauses', 'Spendthrift, HEMS and incentive distribution provisions', 'Letters of wishes and statements of family values']],
    'estate' => ['doc', 'Estate & Succession Planning',
        'The documents that work alongside the trust, so nothing is left outside the plan and the family is protected if someone becomes incapacitated.',
        ['Pour-over wills and guardianship nominations', 'Durable and financial powers of attorney', 'Healthcare directives and living wills', 'Business succession and buy-sell agreements', 'Life-insurance planning with trust ownership', 'Probate avoidance and estate settlement']],
    'entities' => ['building', 'Entity & LLC Structuring',
        'We form and document the entities the trust owns, keeping liabilities separate and management clear.',
        ['Real Estate Holding LLC and subsidiary property LLCs', 'Operating agreements and appointed-manager terms', 'Nigerian property holding companies under CAMA 2020', 'Family business holding companies and shareholder agreements', 'Deeds, assignments and membership-interest transfers', 'Annual compliance and registered-agent coordination']],
    'crossborder' => ['globe', 'Cross-Border U.S.–Nigeria Planning',
        'Families with lives in two countries face two legal systems. We coordinate them so the trust works in both.',
        ['Structuring for U.S. citizens, residents and non-residents', 'Nigerian land: Land Use Act and Governor\'s consent', 'Foreign trust reporting (e.g. IRS Forms 3520 / 3520-A)', 'FATCA, CRS and bank-account reporting coordination', 'Recognition of documents across jurisdictions', 'Diaspora family succession and repatriation planning']],
    'admin' => ['users', 'Trust Administration & Fiduciary Counsel',
        'We guide trustees through their duties, and help families resolve disagreements before they become litigation.',
        ['Trustee duties, investment standards and record keeping', 'Distribution decisions and beneficiary requests', 'Trust accounting and beneficiary reporting', 'Trustee resignation, removal and successor appointment', 'Trust modification and decanting where permitted', 'Family mediation and dispute resolution']],
    'digital' => ['key', 'Digital Asset Law',
        'Crypto held in trust needs legal clarity on authority, custody and inheritance. We draft those provisions with the Digital Asset Office.',
        ['Trust-deed powers for digital assets (BTC, XRP, XLM, USDT)', 'Qualified-custodian and multi-signature agreements', 'Key-succession and incapacity protocols', 'Regulatory compliance, including SEC Nigeria digital-asset rules', 'Tax reporting for digital-asset transactions', 'Policies on staking, lending and stablecoin exposure']],
];

/**
 * OFFICES — replace the TBC addresses with the real ones.
 * A map is shown automatically once 'address' is a real street address.
 */
$OFFICES = [
    'us' => [
        'name'    => 'United States Office',
        'address' => '', // e.g. '123 Main Street, Suite 400, City, ST 00000'
        'phone'   => CONTACT_PHONE,
        'email'   => CONTACT_EMAIL,
        'hours'   => ['Mon–Fri: 9:00am – 5:30pm (ET)', 'Evenings by appointment'],
        'serves'  => 'U.S. trusts, LLCs, estate planning and foreign-trust reporting.',
    ],
    'ng' => [
        'name'    => 'Lagos, Nigeria Office',
        'address' => '', // e.g. 'Plot 0, Street Name, Victoria Island, Lagos'
        'phone'   => CONTACT_PHONE,
        'email'   => CONTACT_EMAIL,
        'hours'   => ['Mon–Fri: 9:00am – 5:00pm (WAT)', 'Video consultations available'],
        'serves'  => 'Nigerian trust deeds, property holding companies, Governor\'s consent and succession.',
    ],
];

/** LEGAL NEWS & INSIGHTS — the firm's own educational articles. */
$NEWS = [
    [
        'slug' => 'revocable-vs-irrevocable-family-trusts',
        'date' => '2026-12-15',
        'cat'  => 'Trust Planning',
        'title'=> 'Revocable or irrevocable? Choosing the right family trust',
        'excerpt' => 'The most important early decision in trust planning is whether the settlor keeps the power to change the trust. Here is how the two options compare.',
        'body' => [
            'Every family trust begins with one basic choice: should the person creating it, the settlor, keep the power to change or revoke it? The answer shapes control, protection and tax outcomes for decades.',
            '<h3>Revocable living trusts</h3>A revocable trust lets the settlor amend it, add or remove assets, or end it entirely during their lifetime. Its main benefits are avoiding probate and keeping the estate private. Because the settlor keeps control, the assets are generally still treated as theirs for creditor and estate-tax purposes.',
            '<h3>Irrevocable trusts</h3>An irrevocable trust generally cannot be changed by the settlor once it is signed and funded. In exchange for giving up direct control, the assets can be removed from the settlor\'s taxable estate and are typically better protected from future creditors. A well-drafted irrevocable trust can still allow flexibility through a protector, trustee discretion, or defining beneficiaries as a class.',
            '<h3>Using both</h3>Many families use a revocable trust as their core estate plan and one or more irrevocable trusts for specific goals, such as holding life insurance, real estate LLC interests or long-term multi-generation wealth.',
            'The right combination depends on the family\'s assets, residency, citizenship and goals. We recommend reviewing the options with counsel before any assets are transferred.',
        ],
    ],
    [
        'slug' => 'funding-a-trust-us-and-nigeria',
        'date' => '2026-12-02',
        'cat'  => 'Cross-Border',
        'title'=> 'Funding the trust: moving property into trust in the U.S. and Nigeria',
        'excerpt' => 'A trust only protects what it actually owns. Transferring real estate works very differently in the two countries.',
        'body' => [
            'One of the most common mistakes in estate planning is signing a trust deed and never transferring assets into it. An unfunded trust does little. The steps for funding it depend on where each asset sits.',
            '<h3>United States</h3>U.S. real estate is commonly moved into an LLC, and the LLC membership interest is then assigned to the trust. This involves recording a new deed to the LLC, updating title insurance and property insurance, and checking any mortgage terms that restrict transfers. Brokerage accounts and business interests are re-registered in the trustees\' names.',
            '<h3>Nigeria</h3>Under the Land Use Act, the transfer of an interest in land generally requires the consent of the State Governor. Families often hold Nigerian property through a holding company incorporated with the Corporate Affairs Commission. The trustees then hold the shares, and the share transfer and the land transfer each need their own documentation and timelines.',
            '<h3>Plan the sequence</h3>Funding should follow a written checklist that sets out each asset, its current owner, the receiving entity, the documents needed and who is responsible. That keeps the structure in the diagram consistent with the legal title on record.',
        ],
    ],
    [
        'slug' => 'holding-crypto-in-a-family-trust',
        'date' => '2026-11-18',
        'cat'  => 'Digital Assets',
        'title'=> 'Holding cryptocurrency in a family trust: what the deed must say',
        'excerpt' => 'BTC, XRP, XLM and USDT can be held in trust, but only if the trust deed gives trustees clear authority and custody rules.',
        'body' => [
            'Digital assets raise questions that traditional trust deeds were never written to answer. Who can sign a transaction? What happens if a keyholder dies? Are trustees allowed to hold a volatile asset at all?',
            '<h3>Express authority</h3>The deed should expressly authorise trustees to acquire, hold and dispose of digital assets. It should also relax or modify any default diversification duty where the family intends to keep a concentrated position.',
            '<h3>Custody standards</h3>The deed or an investment policy should require institutional-grade custody, multi-party approval for transfers, and record keeping. It should also prohibit any single individual from holding sole control of private keys.',
            '<h3>Succession of keys</h3>A key-succession protocol, recorded separately and never containing the secrets themselves, lets the remaining keyholders replace a departed trustee\'s key without the assets ever moving to an individual.',
            'We draft these provisions together with the Digital Asset Office, so the legal documents match the way the assets are actually held.',
        ],
    ],
    [
        'slug' => 'choosing-a-trustee',
        'date' => '2026-11-04',
        'cat'  => 'Trustees',
        'title'=> 'Choosing a trustee: family member, professional, or both?',
        'excerpt' => 'The trustee holds legal title to everything in the trust. Here is how families balance trust, expertise and independence.',
        'body' => [
            'A trustee owes fiduciary duties of loyalty, prudence and impartiality to every beneficiary. Choosing who fills that role is one of the most consequential decisions a settlor makes.',
            '<h3>Family trustees</h3>A family member knows the family\'s values and relationships. Serving can be demanding, though, and it can strain relationships when a sibling or cousin has to decline a distribution request.',
            '<h3>Professional or corporate trustees</h3>A professional trustee brings experience, continuity and independence. In Nigeria, trustee companies are regulated by the Securities and Exchange Commission.',
            '<h3>A blended approach</h3>Many families appoint a family trustee alongside an independent co-trustee, with a protector who can remove and replace trustees. This balances personal knowledge with objectivity, and it keeps the trust running when circumstances change.',
        ],
    ],
];

function find_by(array $list, string $key, string $value): ?array
{
    foreach ($list as $row) {
        if (($row[$key] ?? null) === $value) {
            return $row;
        }
    }
    return null;
}

function fmt_date(string $ymd): string
{
    $t = strtotime($ymd);
    return $t ? date('F j, Y', $t) : $ymd;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $out .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $out;
}

/* ---------------------------------------------------------------------------
   Once the admin database is set up, its content replaces the defaults above.
   --------------------------------------------------------------------------- */
if (db_ready() && !defined('QFT_DEFAULTS_ONLY')) {
    try {
        $__pdo = db();

        $__rows = $__pdo->query('SELECT * FROM practice_areas ORDER BY sort_order, id')->fetchAll();
        if ($__rows) {
            $PRACTICE_AREAS = [];
            foreach ($__rows as $__r) {
                $PRACTICE_AREAS[$__r['slug']] = [$__r['icon'], $__r['title'], $__r['intro'], text_lines($__r['items'])];
            }
        }

        $__rows = $__pdo->query('SELECT * FROM offices ORDER BY sort_order, id')->fetchAll();
        if ($__rows) {
            $OFFICES = [];
            foreach ($__rows as $__r) {
                $OFFICES[$__r['office_key']] = [
                    'name' => $__r['name'], 'address' => $__r['address'], 'phone' => $__r['phone'] ?: CONTACT_PHONE,
                    'email' => $__r['email'] ?: CONTACT_EMAIL, 'hours' => text_lines($__r['hours']), 'serves' => $__r['serves'],
                ];
            }
        }

        $ATTORNEYS = array_map(static fn($r) => [
            'slug' => $r['slug'], 'name' => $r['name'], 'title' => $r['title'], 'photo' => $r['photo'],
            'office' => $r['office_key'], 'practice' => array_values(array_filter(array_map('trim', explode(',', $r['practice'])))),
            'email' => $r['email'], 'phone' => $r['phone'], 'admissions' => text_lines($r['admissions']),
            'education' => text_lines($r['education']), 'languages' => text_lines($r['languages']), 'bio' => text_paras($r['bio']),
        ], $__pdo->query('SELECT * FROM attorneys WHERE published = 1 ORDER BY sort_order, name')->fetchAll());

        $NEWS = array_map(static function ($r) {
            $blocks = array_map(static function ($b) {
                if (preg_match('/^##\s*([^\r\n]+)\R?(.*)$/s', $b, $m)) {
                    return '<h3>' . trim($m[1]) . '</h3>' . trim($m[2]);
                }
                return $b;
            }, text_paras($r['body']));
            return ['slug' => $r['slug'], 'date' => $r['published_at'], 'cat' => $r['category'],
                    'title' => $r['title'], 'excerpt' => $r['excerpt'], 'body' => $blocks];
        }, $__pdo->query('SELECT * FROM news WHERE published = 1 AND published_at <= CURDATE() ORDER BY published_at DESC, id DESC')->fetchAll());
        unset($__pdo, $__rows, $__r);
    } catch (PDOException $e) {
        // Keep the built-in defaults if anything goes wrong.
    }
}
