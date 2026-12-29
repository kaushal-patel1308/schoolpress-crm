<?php

namespace App\Services;

use App\Models\Page;

class StarterPagesService
{
    public static function seedDefaults(?int $adminUserId = null): void
    {
        $pages = [
            [
                'slug'         => 'home',
                'title'        => 'Accueil',
                'is_homepage'  => true,
                'show_in_nav'  => true,
                'nav_order'    => 1,
                'is_published' => true,
                'meta_description' => 'École Supérieure de Management, Marketing Digital & Entrepreneuriat à Paris.',
                'html_content' => self::homeHtml(),
                'css_content'  => self::sharedCss(),
            ],
            [
                'slug'         => 'about',
                'title'        => 'À propos',
                'is_homepage'  => false,
                'show_in_nav'  => true,
                'nav_order'    => 2,
                'is_published' => true,
                'meta_description' => 'Découvrez SAME-PARIS, notre pédagogie et nos campus.',
                'html_content' => self::aboutHtml(),
                'css_content'  => self::sharedCss(),
            ],
            [
                'slug'         => 'contact',
                'title'        => 'Contact',
                'is_homepage'  => false,
                'show_in_nav'  => true,
                'nav_order'    => 3,
                'is_published' => true,
                'meta_description' => 'Contactez notre équipe pédagogique et administrative.',
                'html_content' => self::contactHtml(),
                'css_content'  => self::sharedCss(),
            ],
        ];

        foreach ($pages as $p) {
            Page::firstOrCreate(['slug' => $p['slug']], $p + ['created_by' => $adminUserId, 'updated_by' => $adminUserId]);
        }
    }

    private static function sharedCss(): string
    {
        return <<<CSS
.sp-hero { background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #0f172a 100%); color: #ffffff; padding: 72px 24px; }
.sp-container { max-width: 1140px; margin: 0 auto; }
.sp-badge { display: inline-block; padding: 6px 14px; border-radius: 999px; background: rgba(59,130,246,0.2); border: 1px solid rgba(96,165,250,0.4); color: #bfdbfe; font-size: 12px; font-weight: 600; margin-bottom: 16px; }
.sp-hero h1 { font-size: 42px; line-height: 1.15; font-weight: 800; margin: 0 0 16px 0; }
.sp-hero p { font-size: 18px; line-height: 1.6; color: #cbd5e1; max-width: 680px; margin: 0 0 28px 0; }
.sp-btn-primary { display: inline-block; background: #1b84ff; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; font-size: 15px; margin-right: 12px; }
.sp-btn-outline { display: inline-block; border: 1px solid #64748b; color: #f8fafc; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; font-size: 15px; }
.sp-section { padding: 64px 24px; background: #ffffff; }
.sp-section-alt { padding: 64px 24px; background: #f8fafc; }
.sp-grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 24px; margin-top: 32px; }
.sp-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 28px; box-shadow: 0 2px 10px rgba(15,23,42,0.04); }
.sp-card h3 { font-size: 18px; font-weight: 700; color: #0f172a; margin: 0 0 10px 0; }
.sp-card p { font-size: 14px; line-height: 1.6; color: #475569; margin: 0; }
.sp-grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 32px; align-items: center; }
CSS;
    }

    private static function homeHtml(): string
    {
        return <<<HTML
<section class="sp-hero">
  <div class="sp-container">
    <span class="sp-badge">Portail Officiel &amp; Intranet Étudiant</span>
    <h1>Bienvenue à SAME-PARIS</h1>
    <p>École Supérieure de Management, Marketing Digital &amp; Entrepreneuriat à Paris. Des formations professionnalisantes et un suivi académique moderne.</p>
    <a href="admin/login" class="sp-btn-primary">Connexion Portail</a>
    <a href="page/about" class="sp-btn-outline">Découvrir l'école</a>
  </div>
</section>
<section class="sp-section">
  <div class="sp-container">
    <h2 style="font-size:28px;font-weight:800;color:#0f172a;margin:0 0 8px 0;">Nos Pôles d'Excellence</h2>
    <p style="color:#475569;margin:0;">Un accompagnement complet pour étudiants, enseignants et managers.</p>
    <div class="sp-grid-3">
      <div class="sp-card">
        <h3>Marketing Digital &amp; Web</h3>
        <p>Entrepreneuriat numérique, e-commerce, acquisition et stratégie de monétisation.</p>
      </div>
      <div class="sp-card">
        <h3>Finance &amp; Gestion</h3>
        <p>Analyse financière, contrôle de gestion et pilotage d'entreprise.</p>
      </div>
      <div class="sp-card">
        <h3>Intranet Tout-en-Un</h3>
        <p>Emploi du temps, notes pondérées par coefficients, présences par séance et paiements en ligne.</p>
      </div>
    </div>
  </div>
</section>
HTML;
    }

    private static function aboutHtml(): string
    {
        return <<<HTML
<section class="sp-hero" style="padding:56px 24px;">
  <div class="sp-container">
    <span class="sp-badge">À propos de notre établissement</span>
    <h1>Excellence Académique &amp; Innovation</h1>
    <p>SAME-PARIS forme les leaders de demain grâce à une pédagogie pratique et un intranet unifié.</p>
  </div>
</section>
<section class="sp-section">
  <div class="sp-container sp-grid-2">
    <div>
      <h2 style="font-size:26px;font-weight:800;color:#0f172a;margin:0 0 14px 0;">Notre Mission Pédagogique</h2>
      <p style="color:#475569;line-height:1.7;margin:0 0 14px 0;">Nous accompagnons chaque étudiant de la première année au Master avec des intervenants issus du monde professionnel, des projets concrets et une évaluation transparente par coefficients.</p>
      <p style="color:#475569;line-height:1.7;margin:0;">Notre plateforme intranet centralise les emplois du temps, les justificatifs administratifs, le suivi des présences par matière et les relevés de notes pondérés.</p>
    </div>
    <div class="sp-card" style="background:#f8fafc;">
      <h3>Chiffres Clés</h3>
      <p style="margin-bottom:10px;"><strong>94%</strong> de réussite aux examens finaux</p>
      <p style="margin-bottom:10px;"><strong>100%</strong> suivi numérique (Présences, Notes, Paiements)</p>
      <p><strong>Paris</strong> — Campus connecté au cœur de la capitale</p>
    </div>
  </div>
</section>
HTML;
    }

    private static function contactHtml(): string
    {
        return <<<HTML
<section class="sp-hero" style="padding:56px 24px;">
  <div class="sp-container">
    <span class="sp-badge">Admission &amp; Administration</span>
    <h1>Contactez SAME-PARIS</h1>
    <p>Une question sur nos programmes, inscriptions ou votre accès intranet ? Écrivez-nous.</p>
  </div>
</section>
<section class="sp-section-alt">
  <div class="sp-container sp-grid-3">
    <div class="sp-card">
      <h3>Adresse du Campus</h3>
      <p>Paris, France<br>Accueil du lundi au vendredi, 09h00 – 18h00</p>
    </div>
    <div class="sp-card">
      <h3>Email Administration</h3>
      <p>contact@intranetsameparis.fr<br>Réponse sous 24 heures ouvrées</p>
    </div>
    <div class="sp-card">
      <h3>Téléphone</h3>
      <p>+33 1 42 00 00 00<br>Service scolarité &amp; admissions</p>
    </div>
  </div>
</section>
HTML;
    }
}
