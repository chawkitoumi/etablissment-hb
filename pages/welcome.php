<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Établissement Habib Bourguiba — Portail scolaire moderne : Primaire, Collège et Lycée jusqu'au Baccalauréat. Clubs, activités, informations et pré-inscriptions en ligne.">
    <title>Établissement Habib Bourguiba — Primaire, Collège & Lycée · Portail Officiel</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/themes.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/welcome.css">
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        /* ============================================================
           ENHANCEMENTS (compléments sans casser styles.css existant)
           ============================================================ */
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
        }
        .gallery-item {
            position: relative;
            overflow: hidden;
            border-radius: 14px;
            cursor: pointer;
            aspect-ratio: 4 / 3;
            background: #1e293b;
        }
        .gallery-item img {
            width: 100%; height: 100%; object-fit: cover;
            transition: transform .5s ease;
        }
        .gallery-item:hover img { transform: scale(1.08); }
        .gallery-item::after {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(180deg, transparent 40%, rgba(0,0,0,.75));
            opacity: 0; transition: opacity .3s;
        }
        .gallery-item:hover::after { opacity: 1; }
        .gallery-caption {
            position: absolute; bottom: 12px; left: 14px; right: 14px;
            color: #fff; font-size: .9rem; font-weight: 600;
            opacity: 0; transform: translateY(6px); transition: all .3s;
            z-index: 2;
        }
        .gallery-item:hover .gallery-caption { opacity: 1; transform: translateY(0); }

        .events-list { display: flex; flex-direction: column; gap: 12px; }
        .event-card {
            display: flex; align-items: center; gap: 16px;
            padding: 16px; background: #fff;
            border: 1px solid #ece6fa; box-shadow: 0 4px 14px rgba(76,29,149,.05);
            border-radius: 14px; transition: transform .2s;
        }
        .event-card:hover { transform: translateX(4px); border-color: var(--primary, #7c3aed); }
        .event-date {
            min-width: 64px; text-align: center; padding: 8px;
            background: var(--primary, #7c3aed); color: #fff;
            border-radius: 10px; font-weight: 700;
        }
        .event-date .day { font-size: 1.4rem; line-height: 1; }
        .event-date .month { font-size: .7rem; text-transform: uppercase; }
        .event-body h4 { margin: 0 0 4px; font-size: 1rem; }
        .event-body p { margin: 0; font-size: .85rem; opacity: .75; }

        .video-wrapper {
            position: relative; padding-bottom: 56.25%;
            border-radius: 16px; overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,.3);
        }
        .video-wrapper iframe {
            position: absolute; inset: 0; width: 100%; height: 100%; border: 0;
        }

        .palmares-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
        }
        .palmares-card {
            text-align: center; padding: 24px 16px;
            background: linear-gradient(145deg, rgba(124,58,237,.12), rgba(124,58,237,.02));
            border: 1px solid rgba(124,58,237,.25);
            border-radius: 16px;
        }
        .palmares-value {
            font-size: 2.4rem; font-weight: 800;
            background: linear-gradient(135deg, #7c3aed, #c026d3);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .palmares-label { font-size: .85rem; opacity: .8; margin-top: 4px; }

        .map-wrapper {
            border-radius: 16px; overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,.15);
            height: 320px;
        }
        .map-wrapper iframe { width: 100%; height: 100%; border: 0; }

        /* Fix compteurs */
        .counter { font-variant-numeric: tabular-nums; }

        /* Améliore responsive du modal */
        @media (max-width: 640px) {
            .modal-content { padding: 20px 16px; }
            .grid-2 { grid-template-columns: 1fr !important; }
            .hero-buttons { flex-direction: column; }
            .hero-buttons .btn { width: 100%; }
        }

        /* Pending banner */
        .pending-banner {
            display: flex; gap: 12px; align-items: flex-start;
            padding: 12px 14px; background: rgba(245,158,11,.1);
            border: 1px solid rgba(245,158,11,.35); border-radius: 12px;
            margin-bottom: 16px; font-size: .9rem;
        }
        .pending-banner strong { display: block; margin-bottom: 4px; }
        .pending-banner p { margin: 0; opacity: .85; font-size: .85rem; }

        /* Toast */
        .toast-container { position: fixed; top: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 10px; }
        .toast {
            display: flex; align-items: center; gap: 10px;
            padding: 12px 18px; border-radius: 12px; background: #fff; color: #0f172a;
            box-shadow: 0 10px 40px rgba(0,0,0,.15); font-weight: 500;
            transform: translateX(120%); transition: transform .3s;
        }
        .toast.show { transform: translateX(0); }
        .toast.success { border-left: 4px solid #10b981; }
        .toast.error   { border-left: 4px solid #ef4444; }
    </style>
</head>
<body class="welcome-body">

    <!-- ========================= NAVBAR ========================= -->
    <header class="navbar" id="navbar">
        <div class="container nav-container">
            <a href="#" class="logo">
                <div class="logo-icon"><i data-lucide="graduation-cap"></i></div>
                <div class="logo-brand">
                    <span class="logo-text">Habib Bourguiba</span>
                    <span class="logo-tagline">Établissement · Primaire, Collège & Lycée</span>
                </div>
            </a>

            <nav class="nav-links">
                <a href="#parcours">Parcours</a>
                <a href="#clubs">Nos Clubs</a>
                <a href="#activites">Nos Activités</a>
                <a href="#galerie">Galerie</a>
                <a href="#informations">Informations</a>
                <a href="#roles">Espaces</a>
                <a href="#faq">FAQ</a>
                <a href="#contact">Contact</a>
            </nav>

            <div class="nav-actions">
                <button class="btn btn-outline" onclick="openAuthModal('login')">
                    <i data-lucide="log-in"></i> Connexion
                </button>
                <button class="btn btn-primary" onclick="openAuthModal('register')">
                    <i data-lucide="user-plus"></i> 1ère Inscription
                </button>
            </div>
        </div>
    </header>

    <!-- ========================= HERO ========================= -->
    <section class="hero">
        <div class="hero-bg-glow"></div>
        <div class="container hero-container">
            <div class="hero-content">
                <div class="badge">
                    <span class="badge-dot"></span>
                    <span>Année scolaire 2026-2027 · Pré-inscriptions ouvertes</span>
                </div>
                <h1>
                    Établissement <br>
                    <span class="text-gradient">Habib Bourguiba.</span>
                </h1>
                <p class="hero-subtitle">
                    Un parcours d'excellence <strong>du Primaire au Baccalauréat</strong> : épanouissement culturel, <strong>clubs créatifs</strong>, <strong>activités pédagogiques</strong> et suivi scolaire connecté en temps réel pour les parents et élèves.
                </p>
                <div class="hero-buttons">
                    <button class="btn btn-primary btn-lg" onclick="openAuthModal('register')">
                        <i data-lucide="sparkles"></i> 1ère Inscription en ligne
                    </button>
                    <button class="btn btn-outline btn-lg" onclick="openAuthModal('login')">
                        <i data-lucide="log-in"></i> Accéder à mon espace
                    </button>
                </div>
                <div class="hero-trust">
                    <div class="trust-item"><i data-lucide="book-open"></i> Primaire → Bac</div>
                    <div class="trust-item"><i data-lucide="users"></i> Suivi Parents</div>
                    <div class="trust-item"><i data-lucide="lock"></i> Données Isolées</div>
                </div>
            </div>

            <div class="hero-image">
                <!-- Image réelle d'élèves -->
                <img src="https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&w=900&q=80"
                     alt="Élèves de l'Établissement Habib Bourguiba"
                     style="width:100%; border-radius:24px; box-shadow: 0 30px 80px rgba(0,0,0,.35);">
                <div class="floating-badge top-right">
                    <i data-lucide="award" class="text-green"></i> Primaire → Bac
                </div>
                <div class="floating-badge bottom-left">
                    <i data-lucide="trending-up" class="text-blue"></i> 98% Réussite au Bac
                </div>
                <div class="floating-badge mid-left">
                    <i data-lucide="calendar" class="text-purple"></i> Suivi Temps Réel
                </div>
            </div>
        </div>
    </section>

    <!-- ========================= STATS ========================= -->
    <section class="stats-section" id="stats">
        <div class="container stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i data-lucide="users"></i></div>
                <h3 class="counter" data-target="1240" data-suffix="+">1 240+</h3>
                <p>Élèves inscrits (Primaire, Collège, Lycée)</p>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i data-lucide="graduation-cap"></i></div>
                <h3 class="counter" data-target="86" data-suffix="">86</h3>
                <p>Enseignants dédiés</p>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i data-lucide="palette"></i></div>
                <h3 class="counter" data-target="18" data-suffix="">18</h3>
                <p>Clubs éducatifs</p>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i data-lucide="star"></i></div>
                <h3 class="counter" data-target="98" data-suffix="%">98%</h3>
                <p>Satisfaction des parents</p>
            </div>
        </div>
    </section>

    <!-- ========================= PARCOURS ========================= -->
    <section class="section" id="parcours">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">Du Primaire au Baccalauréat</span>
                <h2>Un parcours complet, <br>du début jusqu'au diplôme.</h2>
                <p>À l'Établissement Habib Bourguiba, chaque élève est accompagné dès ses premières années jusqu'à l'obtention de son Baccalauréat.</p>
            </div>

            <!-- Primaire -->
            <div class="feature-card reveal" style="display:flex; gap:24px; align-items:center; flex-wrap:wrap; margin-bottom:28px;">
                <img src="https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=800&q=80"
                     alt="Élèves du primaire en classe"
                     style="width:100%; max-width:420px; height:260px; object-fit:cover; border-radius:16px; flex:1 1 320px;">
                <div style="flex:1 1 320px;">
                    <span class="section-badge">Cycle 1 · Primaire (CP → CM2)</span>
                    <h3 style="margin-top:12px; font-size:1.6rem;">Les fondations de la réussite</h3>
                    <p style="margin-top:10px;">Apprentissage de la lecture, de l'écriture et des mathématiques dans un cadre bienveillant. Éveil à la curiosité, aux langues (arabe, français, anglais) et aux sciences, avec un accompagnement personnalisé de chaque élève.</p>
                    <ul style="margin-top:14px; line-height:1.9;">
                        <li>✓ Classes de CP à CM2</li>
                        <li>✓ Initiation aux langues et à l'informatique</li>
                        <li>✓ Clubs créatifs et activités d'éveil</li>
                        <li>✓ Suivi individualisé et communication parents</li>
                    </ul>
                </div>
            </div>

            <!-- Collège -->
            <div class="feature-card reveal" style="display:flex; gap:24px; align-items:center; flex-wrap:wrap; flex-direction:row-reverse; margin-bottom:28px;">
                <img src="https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&w=800&q=80"
                     alt="Élèves du collège en cours de sciences"
                     style="width:100%; max-width:420px; height:260px; object-fit:cover; border-radius:16px; flex:1 1 320px;">
                <div style="flex:1 1 320px;">
                    <span class="section-badge">Cycle 2 · Collège (7ème → 9ème)</span>
                    <h3 style="margin-top:12px; font-size:1.6rem;">Consolider et approfondir</h3>
                    <p style="margin-top:10px;">Le collège consolide les acquis et introduit des matières plus spécialisées : sciences physiques, sciences de la vie et de la terre, histoire-géographie et technologies. L'élève développe méthode, autonomie et esprit critique en préparation du lycée.</p>
                    <ul style="margin-top:14px; line-height:1.9;">
                        <li>✓ De la 7ème à la 9ème année</li>
                        <li>✓ Sciences, technologie et langues renforcées</li>
                        <li>✓ Préparation au diplôme de fin d'études de base</li>
                        <li>✓ Orientation et accompagnement personnalisé</li>
                    </ul>
                </div>
            </div>

            <!-- Lycée -->
            <div class="feature-card reveal" style="display:flex; gap:24px; align-items:center; flex-wrap:wrap;">
                <img src="https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&w=800&q=80"
                     alt="Lycéens remise des diplômes du Baccalauréat"
                     style="width:100%; max-width:420px; height:260px; object-fit:cover; border-radius:16px; flex:1 1 320px;">
                <div style="flex:1 1 320px;">
                    <span class="section-badge">Cycle 3 · Lycée (1ère → Terminale) · Bac</span>
                    <h3 style="margin-top:12px; font-size:1.6rem;">Vers le diplôme du Baccalauréat</h3>
                    <p style="margin-top:10px;">Le lycée prépare les élèves aux épreuves du Baccalauréat dans les séries scientifiques, économiques et littéraires. Encadrement renforcé, examens blancs, orientation post-bac et suivi individualisé jusqu'à l'obtention du diplôme.</p>
                    <ul style="margin-top:14px; line-height:1.9;">
                        <li>✓ Sections scientifiques, économiques et littéraires</li>
                        <li>✓ Examens blancs et préparation intensive au Bac</li>
                        <li>✓ Orientation universitaire et conseils de carrière</li>
                        <li>✓ Cérémonie de remise des diplômes</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================= PALMARÈS ========================= -->
    <section class="section" id="palmares" style="background: rgba(255,255,255,0.02);">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">🏆 Palmarès</span>
                <h2>Des résultats <br>qui parlent d'eux-mêmes.</h2>
                <p>Les performances de nos élèves au Baccalauréat et aux concours nationaux.</p>
            </div>
            <div class="palmares-grid">
                <div class="palmares-card reveal">
                    <div class="palmares-value">98%</div>
                    <div class="palmares-label">Taux de réussite au Bac 2025</div>
                </div>
                <div class="palmares-card reveal">
                    <div class="palmares-value">72%</div>
                    <div class="palmares-label">Mentions (Très Bien & Bien)</div>
                </div>
                <div class="palmares-card reveal">
                    <div class="palmares-value">3</div>
                    <div class="palmares-label">Élèves dans le top 100 national</div>
                </div>
                <div class="palmares-card reveal">
                    <div class="palmares-value">15</div>
                    <div class="palmares-label">Prix aux Olympiades de Maths</div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================= NOS CLUBS ========================= -->
    <section class="section" id="clubs">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">Épanouissement & Talents</span>
                <h2>Nos Clubs Éducatifs <br>et Culturels.</h2>
                <p>Des ateliers hebdomadaires encadrés par nos enseignants pour développer la créativité et la curiosité de chaque élève.</p>
                <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                    <button class="btn btn-primary btn-sm club-filter active" data-filter="all">Tous les clubs</button>
                    <button class="btn btn-outline btn-sm club-filter" data-filter="sciences">Sciences & Tech</button>
                    <button class="btn btn-outline btn-sm club-filter" data-filter="culture">Lecture & Arts</button>
                    <button class="btn btn-outline btn-sm club-filter" data-filter="nature">Nature & Logique</button>
                </div>
            </div>

            <div class="grid-3" id="clubs-grid">
                <div class="feature-card reveal club-item" data-category="sciences">
                    <img src="https://images.unsplash.com/photo-1581092160562-40aa08e78837?auto=format&fit=crop&w=600&q=80" alt="Club Robotique et Code" style="width:100%; height:180px; object-fit:cover; border-radius:12px; margin-bottom:16px;">
                    <div class="feature-icon bg-blue"><i data-lucide="cpu"></i></div>
                    <h3>Club Robotique & Code</h3>
                    <p>Initiation à la logique algorithmique avec Scratch, montage de robots éducatifs et défis numériques dès le CE2.</p>
                    <button class="btn btn-outline btn-block" style="margin-top:12px;" onclick="openDetailModal('Club Robotique & Code', 'Mercredi 14h00 - 16h00 · Salle Informatique', 'https://images.unsplash.com/photo-1581092160562-40aa08e78837?auto=format&fit=crop&w=800&q=80', 'Encadré par nos enseignants de sciences, ce club permet aux élèves de concevoir leurs premiers programmes interactifs et petits robots.')">
                        <i data-lucide="eye"></i> Découvrir le club
                    </button>
                </div>

                <div class="feature-card reveal club-item" data-category="culture">
                    <img src="https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=600&q=80" alt="Club Lecture et Conte" style="width:100%; height:180px; object-fit:cover; border-radius:12px; margin-bottom:16px;">
                    <div class="feature-icon bg-orange"><i data-lucide="book-open"></i></div>
                    <h3>Club Lecture & Conte</h3>
                    <p>Ateliers de lecture expressive en arabe et en français, création de recueils illustrés et concours de conteurs.</p>
                    <button class="btn btn-outline btn-block" style="margin-top:12px;" onclick="openDetailModal('Club Lecture & Conte', 'Samedi 09h00 - 11h00 · Bibliothèque', 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=800&q=80', 'Développe le goût de la lecture, l’enrichissement du vocabulaire et la prise de parole en public chez les jeunes lecteurs.')">
                        <i data-lucide="eye"></i> Découvrir le club
                    </button>
                </div>

                <div class="feature-card reveal club-item" data-category="nature">
                    <img src="https://images.unsplash.com/photo-1466692476868-aef1dfb1e735?auto=format&fit=crop&w=600&q=80" alt="Club Écologie et Jardinage" style="width:100%; height:180px; object-fit:cover; border-radius:12px; margin-bottom:16px;">
                    <div class="feature-icon bg-green"><i data-lucide="sprout"></i></div>
                    <h3>Club Écologie & Jardinage</h3>
                    <p>Entretien du jardin pédagogique de l'établissement, plantation d'arbres et ateliers de recyclage créatif.</p>
                    <button class="btn btn-outline btn-block" style="margin-top:12px;" onclick="openDetailModal('Club Écologie & Jardinage', 'Mercredi 14h30 - 16h30 · Jardin Scolaire', 'https://images.unsplash.com/photo-1466692476868-aef1dfb1e735?auto=format&fit=crop&w=800&q=80', 'Sensibilisation pratique à la biodiversité, aux économies d’eau et au respect de l’environnement.')">
                        <i data-lucide="eye"></i> Découvrir le club
                    </button>
                </div>

                <div class="feature-card reveal club-item" data-category="culture">
                    <img src="https://images.unsplash.com/photo-1513364776144-60967b0f800f?auto=format&fit=crop&w=600&q=80" alt="Club Arts Plastiques et Théâtre" style="width:100%; height:180px; object-fit:cover; border-radius:12px; margin-bottom:16px;">
                    <div class="feature-icon bg-pink"><i data-lucide="palette"></i></div>
                    <h3>Club Théâtre & Arts Plastiques</h3>
                    <p>Peinture, dessin, chorale scolaire et préparation des pièces de théâtre pour les fêtes de l'établissement.</p>
                    <button class="btn btn-outline btn-block" style="margin-top:12px;" onclick="openDetailModal('Club Théâtre & Arts Plastiques', 'Samedi 10h00 - 12h00 · Salle Polyvalente', 'https://images.unsplash.com/photo-1513364776144-60967b0f800f?auto=format&fit=crop&w=800&q=80', 'Libère la créativité artistique et renforce la confiance en soi à travers la scène et les arts visuels.')">
                        <i data-lucide="eye"></i> Découvrir le club
                    </button>
                </div>

                <div class="feature-card reveal club-item" data-category="nature">
                    <img src="https://images.unsplash.com/photo-1529699211952-734e80c4d42b?auto=format&fit=crop&w=600&q=80" alt="Club Échecs et Logique" style="width:100%; height:180px; object-fit:cover; border-radius:12px; margin-bottom:16px;">
                    <div class="feature-icon bg-purple"><i data-lucide="puzzle"></i></div>
                    <h3>Club Échecs & Logique</h3>
                    <p>Développement de la concentration, de la mémoire et de l'esprit stratégique avec tournois amicaux trimestriels.</p>
                    <button class="btn btn-outline btn-block" style="margin-top:12px;" onclick="openDetailModal('Club Échecs & Logique', 'Vendredi 15h00 - 16h30 · Salle 4', 'https://images.unsplash.com/photo-1529699211952-734e80c4d42b?auto=format&fit=crop&w=800&q=80', 'Apprentissage des règles et tactiques d’échecs pour stimuler l’attention et le raisonnement mathématique.')">
                        <i data-lucide="eye"></i> Découvrir le club
                    </button>
                </div>

                <div class="feature-card reveal club-item" data-category="sciences">
                    <img src="https://images.unsplash.com/photo-1532094349884-543bc11b234d?auto=format&fit=crop&w=600&q=80" alt="Club Petits Scientifiques" style="width:100%; height:180px; object-fit:cover; border-radius:12px; margin-bottom:16px;">
                    <div class="feature-icon bg-cyan"><i data-lucide="flask-conical"></i></div>
                    <h3>Club Petits Scientifiques</h3>
                    <p>Expériences ludiques d'observation, découverte de l'astronomie et initiation à la démarche expérimentale.</p>
                    <button class="btn btn-outline btn-block" style="margin-top:12px;" onclick="openDetailModal('Club Petits Scientifiques', 'Samedi 09h30 - 11h30 · Laboratoire', 'https://images.unsplash.com/photo-1532094349884-543bc11b234d?auto=format&fit=crop&w=800&q=80', 'Comprendre les phénomènes naturels par l’expérience directe en toute sécurité.')">
                        <i data-lucide="eye"></i> Découvrir le club
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================= ACTIVITÉS ========================= -->
    <section class="section" id="activites" style="background: rgba(255,255,255,0.02);">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">Calendrier & Vie Scolaire</span>
                <h2>Nos Activités <br>Pédagogiques & Sorties.</h2>
                <p>Des événements marquants rythment chaque trimestre de l'année scolaire.</p>
            </div>

            <div class="grid-3">
                <div class="feature-card reveal">
                    <img src="https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=600&q=80" alt="Journée de l'Arbre" style="width:100%; height:170px; object-fit:cover; border-radius:12px; margin-bottom:16px;">
                    <span class="role-tag">Octobre · Tous niveaux</span>
                    <h3 style="margin-top:10px;">Journée de l'Arbre</h3>
                    <p>Plantation collective dans la cour et ateliers de sensibilisation à la protection de la nature.</p>
                </div>

                <div class="feature-card reveal">
                    <img src="https://images.unsplash.com/photo-1509228468518-180dd4864904?auto=format&fit=crop&w=600&q=80" alt="Olympiades de Mathématiques" style="width:100%; height:170px; object-fit:cover; border-radius:12px; margin-bottom:16px;">
                    <span class="role-tag">Décembre · CE1 au Lycée</span>
                    <h3 style="margin-top:10px;">Olympiades de Calcul Mental</h3>
                    <p>Concours inter-classes stimulant la rapidité d'esprit, la logique et l'entraide.</p>
                </div>

                <div class="feature-card reveal">
                    <img src="https://images.unsplash.com/photo-1566127444979-b3d2b654e3d7?auto=format&fit=crop&w=600&q=80" alt="Sorties Culturelles et Musées" style="width:100%; height:170px; object-fit:cover; border-radius:12px; margin-bottom:16px;">
                    <span class="role-tag">Février · CM1 au Lycée</span>
                    <h3 style="margin-top:10px;">Sorties Culturelles & Patrimoine</h3>
                    <p>Visites guidées des musées nationaux et sites historiques tunisiens.</p>
                </div>

                <div class="feature-card reveal">
                    <img src="https://images.unsplash.com/photo-1526676037777-05a232554f77?auto=format&fit=crop&w=600&q=80" alt="Tournoi Sportif Scolaire" style="width:100%; height:170px; object-fit:cover; border-radius:12px; margin-bottom:16px;">
                    <span class="role-tag">Mars · Tous niveaux</span>
                    <h3 style="margin-top:10px;">Tournoi Sportif & Athlétisme</h3>
                    <p>Parcours de motricité, courses de relais et tournois collectifs.</p>
                </div>

                <div class="feature-card reveal">
                    <img src="https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=600&q=80" alt="Semaine des Sciences" style="width:100%; height:170px; object-fit:cover; border-radius:12px; margin-bottom:16px;">
                    <span class="role-tag">Avril · Exposition ouverte</span>
                    <h3 style="margin-top:10px;">Semaine des Sciences & Numérique</h3>
                    <p>Présentation des maquettes, expériences et projets des clubs.</p>
                </div>

                <div class="feature-card reveal">
                    <img src="https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&w=600&q=80" alt="Fête de Fin d'Année" style="width:100%; height:170px; object-fit:cover; border-radius:12px; margin-bottom:16px;">
                    <span class="role-tag">Juin · Élèves & Familles</span>
                    <h3 style="margin-top:10px;">Fête de Fin d'Année & Prix</h3>
                    <p>Spectacle, chorale, remise des prix et célébration des lauréats du Bac.</p>
                </div>
            </div>

            <!-- Prochains événements -->
            <div style="margin-top:48px">
                <h3 style="margin-bottom:16px"><i data-lucide="calendar-clock"></i> Prochains événements</h3>
                <div class="events-list">
                    <div class="event-card">
                        <div class="event-date"><div class="day">15</div><div class="month">Oct</div></div>
                        <div class="event-body">
                            <h4>Journée Portes Ouvertes · Primaire</h4>
                            <p>08h30 – 12h00 · Visite des classes, rencontre avec les enseignants et ateliers démonstratifs.</p>
                        </div>
                    </div>
                    <div class="event-card">
                        <div class="event-date"><div class="day">22</div><div class="month">Nov</div></div>
                        <div class="event-body">
                            <h4>Concert de la Chorale Scolaire</h4>
                            <p>18h00 · Salle Polyvalente · Entrée libre pour les familles.</p>
                        </div>
                    </div>
                    <div class="event-card">
                        <div class="event-date"><div class="day">10</div><div class="month">Déc</div></div>
                        <div class="event-body">
                            <h4>Olympiades de Mathématiques · Finale</h4>
                            <p>09h00 – 12h00 · Amphithéâtre · Remise des prix à 15h00.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================= GALERIE ========================= -->
    <section class="section" id="galerie">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">📸 Galerie Photos</span>
                <h2>La vie à Habib Bourguiba <br>en images.</h2>
                <p>Découvrez nos espaces, nos élèves et nos moments forts en images.</p>
            </div>
            <div class="gallery-grid">
                <div class="gallery-item reveal">
                    <img src="https://images.unsplash.com/photo-1580582932707-520aed937b7b?auto=format&fit=crop&w=600&q=80" alt="Salle de classe moderne">
                    <div class="gallery-caption">Salles de classe modernes</div>
                </div>
                <div class="gallery-item reveal">
                    <img src="https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=600&q=80" alt="Bibliothèque scolaire">
                    <div class="gallery-caption">Bibliothèque & espaces de lecture</div>
                </div>
                <div class="gallery-item reveal">
                    <img src="https://images.unsplash.com/photo-1571260899304-425eee4c7efc?auto=format&fit=crop&w=600&q=80" alt="Laboratoire scientifique">
                    <div class="gallery-caption">Laboratoires scientifiques</div>
                </div>
                <div class="gallery-item reveal">
                    <img src="https://images.unsplash.com/photo-1546410531-bb4caa6b424d?auto=format&fit=crop&w=600&q=80" alt="Salle informatique">
                    <div class="gallery-caption">Salle informatique</div>
                </div>
                <div class="gallery-item reveal">
                    <img src="https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?auto=format&fit=crop&w=600&q=80" alt="Terrain de sport">
                    <div class="gallery-caption">Terrain de sport & installations</div>
                </div>
                <div class="gallery-item reveal">
                    <img src="https://images.unsplash.com/photo-1524178232363-1fb2b075b655?auto=format&fit=crop&w=600&q=80" alt="Élèves en cours">
                    <div class="gallery-caption">Moments de classe</div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================= VIDÉO ========================= -->
    <section class="section" id="video" style="background: rgba(255,255,255,0.02);">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">🎥 Présentation</span>
                <h2>Découvrez l'établissement <br>en 2 minutes.</h2>
                <p>Une immersion dans notre quotidien, nos valeurs et notre projet éducatif.</p>
            </div>
            <div class="video-wrapper reveal">
                <iframe
                    src="https://www.youtube.com/embed/2Xf4dfQ4J4A"
                    title="Présentation de l'Établissement Habib Bourguiba"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen></iframe>
            </div>
        </div>
    </section>

    <!-- ========================= TÉMOIGNAGES ========================= -->
    <section class="section" id="feedback">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">Témoignages & Feedback</span>
                <h2>Ce que disent <br>nos familles.</h2>
                <p>Parents et élèves partagent leur expérience de l'Établissement Habib Bourguiba.</p>
            </div>

            <div class="grid-3">
                <div class="feature-card reveal">
                    <div style="display:flex; align-items:center; gap:12px; margin-bottom:14px;">
                        <img src="https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=120&q=80" alt="Leïla M." style="width:56px; height:56px; border-radius:50%; object-fit:cover;">
                        <div>
                            <strong>Leïla M.</strong>
                            <p style="margin:0; font-size:0.85rem;">Maman d'une élève de CM2</p>
                        </div>
                    </div>
                    <p>« Ma fille a commencé en CP à Habib Bourguiba. Le suivi numérique des notes et des devoirs est un vrai plus. Les enseignants sont à l'écoute et bienveillants. »</p>
                    <div style="margin-top:10px; color:#f5b301;">★★★★★</div>
                </div>

                <div class="feature-card reveal">
                    <div style="display:flex; align-items:center; gap:12px; margin-bottom:14px;">
                        <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=120&q=80" alt="Karim B." style="width:56px; height:56px; border-radius:50%; object-fit:cover;">
                        <div>
                            <strong>Karim B.</strong>
                            <p style="margin:0; font-size:0.85rem;">Père d'un lycéen en Terminale</p>
                        </div>
                    </div>
                    <p>« Mon fils a décroché son Bac avec mention. La préparation aux examens blancs et l'orientation post-bac ont été déterminantes. Un parcours sans rupture. »</p>
                    <div style="margin-top:10px; color:#f5b301;">★★★★★</div>
                </div>

                <div class="feature-card reveal">
                    <div style="display:flex; align-items:center; gap:12px; margin-bottom:14px;">
                        <img src="https://images.unsplash.com/photo-1531123897727-8f129e1688ce?auto=format&fit=crop&w=120&q=80" alt="Sana T." style="width:56px; height:56px; border-radius:50%; object-fit:cover;">
                        <div>
                            <strong>Sana T.</strong>
                            <p style="margin:0; font-size:0.85rem;">Élève en 2ème année du lycée</p>
                        </div>
                    </div>
                    <p>« Les clubs (robotique, théâtre) m'ont permis de découvrir mes passions. On se sent accompagné, et les professeurs croient vraiment en nous. »</p>
                    <div style="margin-top:10px; color:#f5b301;">★★★★★</div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================= INFORMATIONS ========================= -->
    <section class="section" id="informations" style="background: rgba(255,255,255,0.02);">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">Vie Pratique & Règlement</span>
                <h2>Nos Informations <br>Essentielles.</h2>
                <p>Horaires, procédure de pré-inscription et pièces requises pour le dossier élève.</p>
            </div>

            <div class="grid-3">
                <div class="feature-card reveal">
                    <div class="feature-icon bg-blue"><i data-lucide="clock"></i></div>
                    <h3>Horaires de l'Établissement</h3>
                    <p><strong>Primaire :</strong> Accueil dès 07h45 (Cours 08h00 – 12h00)<br>
                    <strong>Collège & Lycée :</strong> Cours 08h00 – 12h00 et 14h00 – 17h00<br>
                    <strong>Secrétariat :</strong> Lun–Ven 08h00–16h30 · Sam 08h00–12h00</p>
                </div>

                <div class="feature-card reveal">
                    <div class="feature-icon bg-green"><i data-lucide="file-check-2"></i></div>
                    <h3>Dossier d'Inscription</h3>
                    <p>Après soumission en ligne, fournir au secrétariat :<br>
                    • Extrait de naissance récent<br>
                    • Certificat médical & carnet de vaccination<br>
                    • 2 photos d'identité & certificat de radiation (si transfert)<br>
                    • Bulletins des années précédentes</p>
                </div>

                <div class="feature-card reveal">
                    <div class="feature-icon bg-purple"><i data-lucide="bell-ring"></i></div>
                    <h3>Annonces & Suivi Numérique</h3>
                    <p>Parents et élèves accèdent aux <strong>bulletins PDF</strong>, devoirs à rendre, emplois du temps, reçus de paiement et messagerie sécurisée avec les enseignants.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================= RÔLES ========================= -->
    <section class="section bg-light" id="roles">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">Portail Connecté</span>
                <h2>Une plateforme, <br>des espaces dédiés.</h2>
                <p>Chaque acteur de l'Établissement dispose de son propre espace isolé et sécurisé.</p>
            </div>
            <div class="roles-grid">
                <div class="role-card reveal">
                    <div class="role-icon bg-blue"><i data-lucide="shield"></i></div>
                    <h3>Admin / Direction</h3>
                    <p>Gère les classes, matières, salles, enseignants et valide les inscriptions.</p>
                    <span class="role-tag">Administration</span>
                </div>
                <div class="role-card reveal">
                    <div class="role-icon bg-orange"><i data-lucide="book-open"></i></div>
                    <h3>Enseignant</h3>
                    <p>Saisie des notes, devoirs, corrections, absences et messagerie avec les parents.</p>
                    <span class="role-tag">Pédagogie</span>
                </div>
                <div class="role-card reveal">
                    <div class="role-icon bg-green"><i data-lucide="calculator"></i></div>
                    <h3>Comptable</h3>
                    <p>Gestion des frais scolaires, encaissements, reçus PDF et notifications.</p>
                    <span class="role-tag">Finance</span>
                </div>
                <div class="role-card reveal">
                    <div class="role-icon bg-pink"><i data-lucide="heart"></i></div>
                    <h3>Parent</h3>
                    <p>Suivi des notes, bulletins, devoirs, absences et paiements de ses enfants.</p>
                    <span class="role-tag">Famille</span>
                </div>
                <div class="role-card reveal">
                    <div class="role-icon bg-cyan"><i data-lucide="backpack"></i></div>
                    <h3>Élève</h3>
                    <p>Consultation de l'emploi du temps, des devoirs et dépôt des travaux.</p>
                    <span class="role-tag">Apprenant</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ========================= FAQ ========================= -->
    <section class="section" id="faq">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">FAQ</span>
                <h2>Questions fréquentes.</h2>
                <p>Tout ce que vous devez savoir sur les inscriptions et la vie scolaire.</p>
            </div>
            <div class="faq-list">
                <details class="faq-item reveal">
                    <summary>Comment fonctionne la 1ère inscription en ligne ?</summary>
                    <p>Cliquez sur « 1ère Inscription », renseignez les coordonnées du parent/tuteur ainsi que l'état civil, le niveau demandé et les antécédents médicaux de l'élève. Votre compte est créé et vous recevrez une confirmation après étude du dossier par l'administration.</p>
                </details>
                <details class="faq-item reveal">
                    <summary>Quels niveaux sont couverts par l'établissement ?</summary>
                    <p>L'Établissement Habib Bourguiba couvre l'intégralité du parcours scolaire : Primaire (CP à CM2), Collège (7ème à 9ème) et Lycée (1ère à Terminale) jusqu'au Baccalauréat.</p>
                </details>
                <details class="faq-item reveal">
                    <summary>Comment inscrire mon enfant à un club éducatif ?</summary>
                    <p>Une fois votre inscription confirmée, vous pouvez sélectionner jusqu'à deux clubs depuis votre espace parent ou directement auprès du secrétariat en début de trimestre.</p>
                </details>
                <details class="faq-item reveal">
                    <summary>Mes données personnelles sont-elles protégées ?</summary>
                    <p>Oui. Chaque établissement dispose d'un cloisonnement strict des données (school_id géré côté serveur), les mots de passe sont chiffrés et l'accès aux bulletins est strictement contrôlé.</p>
                </details>
                <details class="faq-item reveal">
                    <summary>Comment recevoir les bulletins et reçus de paiement ?</summary>
                    <p>Les bulletins trimestriels et reçus de paiement sont générés automatiquement au format PDF dans votre espace parent dès leur publication.</p>
                </details>
            </div>
        </div>
    </section>

    <!-- ========================= CONTACT + CARTE ========================= -->
    <section class="section" id="contact" style="background: rgba(255,255,255,0.02);">
        <div class="container contact-container" style="display:grid; grid-template-columns: 1fr 1fr; gap:32px; align-items:start;">
            <div class="contact-info reveal">
                <span class="section-badge">Nous joindre</span>
                <h2>Contactez l'établissement.</h2>
                <p>Notre secrétariat est à votre disposition pour toute question.</p>
                <div class="contact-details">
                    <div class="contact-item"><i data-lucide="map-pin"></i><div><h4>Adresse</h4><p>Avenue Habib Bourguiba, Tunisie</p></div></div>
                    <div class="contact-item"><i data-lucide="phone"></i><div><h4>Téléphone</h4><p>+216 73 000 000</p></div></div>
                    <div class="contact-item"><i data-lucide="mail"></i><div><h4>Email</h4><p>contact@habib-bourguiba.tn</p></div></div>
                </div>

                <!-- Carte -->
                <div class="map-wrapper" style="margin-top:24px">
                    <iframe
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3238.6471894337284!2d10.181531315259!3d36.806494979952!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x12fd337f5e7ef543%3A0xd671924e714a0275!2sAvenue%20Habib%20Bourguiba%2C%20Tunis!5e0!3m2!1sfr!2stn!4v1700000000000!5m2!1sfr!2stn"
                        allowfullscreen loading="lazy" title="Carte de localisation">
                    </iframe>
                </div>
            </div>

            <div class="contact-form-wrapper reveal">
                <form class="contact-form" id="contact-form" novalidate>
                    <h3>Envoyer un message au secrétariat</h3>
                    <div class="form-group"><label>Nom complet</label><input type="text" id="contact-name" required maxlength="150" placeholder="Votre nom"></div>
                    <div class="form-group"><label>Email</label><input type="email" id="contact-email" required maxlength="150" placeholder="votre@email.com"></div>
                    <div class="form-group"><label>Message</label><textarea id="contact-message" rows="4" required maxlength="1000" placeholder="Votre question..."></textarea></div>
                    <button type="submit" class="btn btn-primary btn-block">
                        <span class="btn-text">Envoyer le message</span>
                        <span class="loader hidden"></span>
                    </button>
                    <div id="contact-alert" class="alert hidden"></div>
                </form>
            </div>
        </div>
    </section>

    <!-- ========================= FOOTER ========================= -->
    <footer class="footer">
        <div class="container footer-content">
            <div class="footer-grid">
                <div class="footer-col footer-brand">
                    <div class="footer-logo">
                        <div class="logo-icon"><i data-lucide="graduation-cap"></i></div>
                        <span>Établissement Habib Bourguiba</span>
                    </div>
                    <p class="footer-desc">Établissement d'excellence : Primaire, Collège et Lycée jusqu'au Baccalauréat.</p>
                </div>
                <div class="footer-col">
                    <h4>Découvrir</h4>
                    <a href="#parcours">Parcours</a>
                    <a href="#clubs">Nos Clubs</a>
                    <a href="#activites">Nos Activités</a>
                    <a href="#galerie">Galerie</a>
                    <a href="#faq">FAQ</a>
                </div>
                <div class="footer-col">
                    <h4>Accès Rapide</h4>
                    <a href="#" onclick="event.preventDefault(); openAuthModal('login')">Connexion</a>
                    <a href="#" onclick="event.preventDefault(); openAuthModal('register')">1ère Inscription</a>
                </div>
                <div class="footer-col">
                    <h4>Contact</h4>
                    <a href="#contact">Avenue Habib Bourguiba</a>
                    <a href="mailto:contact@habib-bourguiba.tn">contact@habib-bourguiba.tn</a>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 Établissement Habib Bourguiba. Tous droits réservés.</p>
                <p class="footer-status"><span class="status-dot"></span> Portail scolaire opérationnel</p>
            </div>
        </div>
    </footer>

    <!-- ========================= MODALE AUTH ========================= -->
    <div class="modal-overlay" id="auth-modal">
        <div class="modal-content" style="max-height: 90vh; overflow-y: auto;">
            <button class="modal-close" onclick="closeAuthModal()" aria-label="Fermer"><i data-lucide="x"></i></button>
            <div class="auth-tabs" data-active="login">
                <button class="auth-tab active" onclick="switchAuthTab('login')">Connexion</button>
                <button class="auth-tab" onclick="switchAuthTab('register')">1ère Inscription</button>
                <div class="auth-indicator"></div>
            </div>

            <!-- LOGIN -->
            <form id="login-form" class="auth-form active-form" novalidate>
                <h2>Bienvenue à Habib Bourguiba</h2>
                <p class="subtitle">Connectez-vous à votre espace sécurisé.</p>
                <div class="form-group">
                    <label>Email</label>
                    <div class="input-with-icon"><i data-lucide="mail"></i><input type="email" id="login-email" required maxlength="150" placeholder="votre@email.com"></div>
                </div>
                <div class="form-group">
                    <label>Mot de passe</label>
                    <div class="input-with-icon">
                        <i data-lucide="lock"></i><input type="password" id="login-password" required placeholder="••••••••">
                        <button type="button" class="toggle-pwd" onclick="togglePassword(this)" aria-label="Afficher le mot de passe"><i data-lucide="eye"></i></button>
                    </div>
                </div>
                <div class="login-options">
                    <label class="remember-me"><input type="checkbox" id="remember-me"><span>Se souvenir de moi</span></label>
                    <a href="#" class="forgot-password" onclick="event.preventDefault(); openForgotModal();">Mot de passe oublié ?</a>
                </div>
                <button type="submit" class="btn btn-primary btn-block" id="login-btn">
                    <span class="btn-text">Se connecter</span><span class="loader hidden"></span>
                </button>
                <div id="login-alert" class="alert hidden"></div>
            </form>

            <!-- INSCRIPTION -->
            <form id="register-form" class="auth-form" novalidate>
                <h2>1ère Inscription en ligne</h2>
                <p class="subtitle">Établissement Habib Bourguiba · Année scolaire 2026-2027</p>
                <div class="pending-banner">
                    <i data-lucide="info"></i>
                    <div><strong>Validation obligatoire :</strong><p>Votre 1ère inscription restera <b>en attente</b> jusqu'à validation par l'administrateur.</p></div>
                </div>

                <div class="grid-2" style="display:grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group"><label>Nom * (Parent)</label><div class="input-with-icon"><i data-lucide="user"></i><input type="text" id="reg-nom" required maxlength="80" placeholder="Ben Ali"></div></div>
                    <div class="form-group"><label>Prénom * (Parent)</label><div class="input-with-icon"><i data-lucide="user"></i><input type="text" id="reg-prenom" required maxlength="80" placeholder="Ahmed"></div></div>
                </div>

                <div class="grid-2" style="display:grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group"><label>Email *</label><div class="input-with-icon"><i data-lucide="mail"></i><input type="email" id="reg-email" required maxlength="150" placeholder="parent@email.com"></div></div>
                    <div class="form-group"><label>Téléphone *</label><div class="input-with-icon"><i data-lucide="phone"></i><input type="tel" id="reg-telephone" required maxlength="30" placeholder="+216 20 000 000"></div></div>
                </div>

                <div class="form-group">
                    <label>Établissement *</label>
                    <div class="input-with-icon">
                        <i data-lucide="building-2"></i>
                        <select id="reg-school" required>
                            <option value="">Chargement des établissements...</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Profil / Rôle demandé *</label>
                    <div class="input-with-icon">
                        <i data-lucide="shield"></i>
                        <select id="reg-role" required>
                            <option value="PARENT" selected>Parent (Pré-inscription Élève)</option>
                            <option value="ENSEIGNANT">Enseignant</option>
                            <option value="COMPTABLE">Comptable / Secrétariat</option>
                        </select>
                    </div>
                </div>

                <div id="reg-dynamic-fields"></div>

                <div class="form-group"><label>Mot de passe * (8 car. min)</label><div class="input-with-icon"><i data-lucide="lock"></i><input type="password" id="reg-password" required minlength="8" placeholder="8 caractères minimum"></div></div>

                <button type="submit" class="btn btn-primary btn-block" id="register-btn">
                    <span class="btn-text">Soumettre la 1ère inscription</span><span class="loader hidden"></span>
                </button>
                <div id="register-alert" class="alert hidden"></div>
            </form>
        </div>
    </div>

    <!-- ========================= MODALE DÉTAIL CLUB ========================= -->
    <div class="modal-overlay" id="detail-modal">
        <div class="modal-content" style="max-width: 560px;">
            <button class="modal-close" onclick="document.getElementById('detail-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <img id="detail-img" src="" alt="" style="width:100%; height:220px; object-fit:cover; border-radius:12px; margin-bottom:16px;">
            <span class="section-badge" id="detail-meta"></span>
            <h2 id="detail-title" style="margin-top:8px;"></h2>
            <p id="detail-desc" style="margin-top:10px;"></p>
            <div style="margin-top:20px; display:flex; gap:10px;">
                <button class="btn btn-primary btn-block" onclick="document.getElementById('detail-modal').classList.remove('active'); openAuthModal('register');">Inscrire mon enfant</button>
                <button class="btn btn-outline" onclick="document.getElementById('detail-modal').classList.remove('active')">Fermer</button>
            </div>
        </div>
    </div>

    <!-- ========================= MODALE MOT DE PASSE OUBLIÉ ========================= -->
    <div class="modal-overlay" id="forgot-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="document.getElementById('forgot-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <h2>Réinitialiser le mot de passe</h2>
            <p class="subtitle">Saisissez votre email. Un lien vous sera envoyé.</p>
            <form id="forgot-form" novalidate>
                <div class="form-group"><label>Email</label><div class="input-with-icon"><i data-lucide="mail"></i><input type="email" id="forgot-email" required maxlength="150" placeholder="votre@email.com"></div></div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('forgot-modal').classList.remove('active')">Annuler</button>
                    <button type="submit" class="btn btn-primary">Envoyer le lien</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        /* ============================================================
           INIT
           ============================================================ */
        if (window.lucide) lucide.createIcons();

        /* ============================================================
           NAVBAR SCROLL
           ============================================================ */
        const navbar = document.getElementById('navbar');
        window.addEventListener('scroll', () => {
            if (navbar) navbar.classList.toggle('scrolled', window.scrollY > 50);
        });

        /* ============================================================
           TOAST universel
           ============================================================ */
        window.showToast = function(message, type = 'success') {
            let container = document.querySelector('.toast-container');
            if (!container) {
                container = document.createElement('div');
                container.className = 'toast-container';
                document.body.appendChild(container);
            }
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            const icon = type === 'success' ? 'check-circle' : 'alert-circle';
            toast.innerHTML = `<i data-lucide="${icon}"></i> <span>${message}</span>`;
            container.appendChild(toast);
            if (window.lucide) lucide.createIcons();
            requestAnimationFrame(() => setTimeout(() => toast.classList.add('show'), 10));
            setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 300); }, 3500);
        };

        /* ============================================================
           COMPTEURS ANIMÉS (fix : affiche valeur finale immédiate si déjà visible)
           ============================================================ */
        (function initCounters() {
            const counters = document.querySelectorAll('.counter');
            const animate = (counter) => {
                const target = +counter.getAttribute('data-target');
                const suffix = counter.getAttribute('data-suffix') || '';
                if (isNaN(target)) return;
                let current = 0;
                const duration = 1200;
                const start = performance.now();

                const step = (now) => {
                    const elapsed = now - start;
                    const progress = Math.min(elapsed / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    current = Math.floor(eased * target);
                    counter.textContent = current.toLocaleString('fr-FR') + suffix;
                    if (progress < 1) requestAnimationFrame(step);
                    else counter.textContent = target.toLocaleString('fr-FR') + suffix;
                };
                requestAnimationFrame(step);
            };

            if ('IntersectionObserver' in window) {
                const obs = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            animate(entry.target);
                            obs.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.4 });
                counters.forEach(c => obs.observe(c));
            } else {
                counters.forEach(animate);
            }
        })();

        /* ============================================================
           REVEAL AU SCROLL
           ============================================================ */
        if ('IntersectionObserver' in window) {
            const revealObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('active');
                        revealObserver.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1 });
            document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));
        }

        /* ============================================================
           FILTRE CLUBS (fix : boutons synchronisés + animation)
           ============================================================ */
        document.querySelectorAll('.club-filter').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.club-filter').forEach(b => {
                    b.classList.remove('btn-primary', 'active');
                    b.classList.add('btn-outline');
                });
                btn.classList.remove('btn-outline');
                btn.classList.add('btn-primary', 'active');

                const filter = btn.getAttribute('data-filter');
                document.querySelectorAll('.club-item').forEach(card => {
                    const match = filter === 'all' || card.getAttribute('data-category') === filter;
                    if (match) {
                        card.style.display = '';
                        card.style.opacity = '0';
                        card.style.transform = 'translateY(10px)';
                        requestAnimationFrame(() => {
                            card.style.transition = 'opacity .3s, transform .3s';
                            card.style.opacity = '1';
                            card.style.transform = 'translateY(0)';
                        });
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });

        /* ============================================================
           MODALE DÉTAIL
           ============================================================ */
        window.openDetailModal = function(title, meta, imgUrl, desc) {
            document.getElementById('detail-title').textContent = title;
            document.getElementById('detail-meta').textContent = meta;
            document.getElementById('detail-img').src = imgUrl;
            document.getElementById('detail-img').alt = title;
            document.getElementById('detail-desc').textContent = desc;
            document.getElementById('detail-modal').classList.add('active');
        };

        /* ============================================================
           MODALE AUTH
           ============================================================ */
        const authModal = document.getElementById('auth-modal');
        if (authModal) {
            window.openAuthModal = function(tab) {
                authModal.classList.add('active');
                window.switchAuthTab(tab || 'login');
            };
            window.closeAuthModal = function() {
                authModal.classList.remove('active');
                document.querySelectorAll('.alert').forEach(a => a.classList.add('hidden'));
            };
            window.switchAuthTab = function(tab) {
                document.querySelector('.auth-tabs').dataset.active = tab;
                document.querySelectorAll('.auth-tab').forEach(btn => {
                    const isLogin = btn.textContent.toLowerCase().includes('connexion');
                    btn.classList.toggle('active', (tab === 'login' && isLogin) || (tab === 'register' && !isLogin));
                });
                document.querySelectorAll('.auth-form').forEach(form => {
                    form.classList.toggle('active-form', form.id === `${tab}-form`);
                });
                localStorage.setItem('last_auth_tab', tab);
            };
            authModal.addEventListener('click', (e) => { if (e.target === authModal) window.closeAuthModal(); });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && authModal.classList.contains('active')) window.closeAuthModal();
            });
        }

        window.openForgotModal = function() {
            if (typeof window.closeAuthModal === 'function') window.closeAuthModal();
            document.getElementById('forgot-modal').classList.add('active');
        };

        window.togglePassword = function(btn) {
            const input = btn.previousElementSibling;
            const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
            input.setAttribute('type', type);
            btn.innerHTML = type === 'text' ? '<i data-lucide="eye-off"></i>' : '<i data-lucide="eye"></i>';
            if (window.lucide) lucide.createIcons();
        };

        /* ============================================================
           CHAMPS DYNAMIQUES
           ============================================================ */
        const roleSelectReg = document.getElementById('reg-role');
        const dynamicFieldsReg = document.getElementById('reg-dynamic-fields');

        const roleTemplates = {
            PARENT: `
                <div class="form-group">
                    <label>Lien de parenté *</label>
                    <div class="input-with-icon">
                        <i data-lucide="users"></i>
                        <select id="reg-relationship" required>
                            <option value="PERE">Père</option>
                            <option value="MERE">Mère</option>
                            <option value="TUTEUR">Tuteur légal</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Adresse complète *</label>
                    <div class="input-with-icon"><i data-lucide="map-pin"></i><input type="text" id="reg-adresse" required placeholder="Rue, Quartier, Ville"></div>
                </div>
                <hr style="margin: 14px 0; opacity: 0.2;">
                <p style="font-weight: 600; margin-bottom: 10px;">Dossier de l'élève à inscrire</p>
                <div class="grid-2" style="display:grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group"><label>Nom de l'élève *</label><div class="input-with-icon"><i data-lucide="user"></i><input type="text" id="reg-eleve-nom" required placeholder="Nom élève"></div></div>
                    <div class="form-group"><label>Prénom de l'élève *</label><div class="input-with-icon"><i data-lucide="user"></i><input type="text" id="reg-eleve-prenom" required placeholder="Prénom élève"></div></div>
                </div>
                <div class="grid-2" style="display:grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group"><label>Date de naissance *</label><div class="input-with-icon"><i data-lucide="calendar"></i><input type="date" id="reg-eleve-dob" required></div></div>
                    <div class="form-group"><label>Lieu de naissance *</label><div class="input-with-icon"><i data-lucide="map-pin"></i><input type="text" id="reg-eleve-lieu" required placeholder="Ex: Tunis"></div></div>
                </div>
                <div class="grid-2" style="display:grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group">
                        <label>Sexe *</label>
                        <div class="input-with-icon">
                            <i data-lucide="users"></i>
                            <select id="reg-eleve-sexe" required>
                                <option value="M">Garçon (M)</option>
                                <option value="F">Fille (F)</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Niveau demandé *</label>
                        <div class="input-with-icon">
                            <i data-lucide="graduation-cap"></i>
                            <select id="reg-eleve-niveau" required>
                                <option value="PRIMAIRE_CP">Primaire · CP</option>
                                <option value="PRIMAIRE_CE1">Primaire · CE1</option>
                                <option value="PRIMAIRE_CE2">Primaire · CE2</option>
                                <option value="PRIMAIRE_CM1">Primaire · CM1</option>
                                <option value="PRIMAIRE_CM2">Primaire · CM2</option>
                                <option value="COLLEGE_7">Collège · 7ème</option>
                                <option value="COLLEGE_8">Collège · 8ème</option>
                                <option value="COLLEGE_9">Collège · 9ème</option>
                                <option value="LYCEE_1">Lycée · 1ère</option>
                                <option value="LYCEE_2">Lycée · 2ème</option>
                                <option value="LYCEE_3">Lycée · Terminale (Bac)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="grid-2" style="display:grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div class="form-group"><label>Année scolaire *</label><div class="input-with-icon"><i data-lucide="calendar"></i><input type="text" id="reg-annee-scolaire" value="2026-2027" required></div></div>
                    <div class="form-group"><label>Photo de l'élève</label><div class="input-with-icon"><i data-lucide="image"></i><input type="file" id="reg-eleve-photo" accept="image/*"></div></div>
                </div>
                <div class="form-group">
                    <label>Antécédents médicaux / Allergies</label>
                    <div class="input-with-icon"><i data-lucide="heart-pulse"></i><input type="text" id="reg-medical" placeholder="Ex: Asthme, allergie alimentaire ou Aucun"></div>
                </div>`,
            ENSEIGNANT: `
                <div class="form-group">
                    <label>Spécialité / Matière enseignée *</label>
                    <div class="input-with-icon">
                        <i data-lucide="book"></i>
                        <input type="text" id="reg-specialty" required maxlength="100" placeholder="Ex: Mathématiques, Français...">
                    </div>
                </div>`,
            COMPTABLE: ''
        };

        function updateRoleFields(role) {
            dynamicFieldsReg.innerHTML = roleTemplates[role] || '';
            if (window.lucide) lucide.createIcons();
        }

        /* ============================================================
           CHARGEMENT ÉTABLISSEMENTS
           ============================================================ */
        (async function loadSchools() {
            const sel = document.getElementById('reg-school');
            if (!sel) return;
            try {
                const r = await fetch('../api/super_admin/schools.php?action=public_list');
                const j = await r.json();
                const list = (j && j.success && Array.isArray(j.data)) ? j.data : [];
                if (!list.length) {
                    sel.innerHTML = '<option value="">Aucun établissement disponible</option>';
                    return;
                }
                sel.innerHTML = '<option value="">-- Choisir votre établissement --</option>' +
                    list.map(s => `<option value="${s.id}">${String(s.name).replace(/</g, '&lt;')}</option>`).join('');
                if (list.length === 1) sel.value = String(list[0].id);
            } catch (e) {
                sel.innerHTML = '<option value="">Impossible de charger les établissements</option>';
            }
        })();

        if (roleSelectReg) {
            updateRoleFields(roleSelectReg.value);
            roleSelectReg.addEventListener('change', (e) => updateRoleFields(e.target.value));
        }

        /* ============================================================
           REMEMBER ME
           ============================================================ */
        document.addEventListener('DOMContentLoaded', () => {
            const rememberedEmail = localStorage.getItem('remembered_email');
            if (rememberedEmail && document.getElementById('login-email')) {
                document.getElementById('login-email').value = rememberedEmail;
                const cb = document.getElementById('remember-me');
                if (cb) cb.checked = true;
            }
            // Restaurer dernier onglet
            const lastTab = localStorage.getItem('last_auth_tab');
            if (lastTab && typeof window.switchAuthTab === 'function') {
                // Optionnel : ne pas ouvrir la modale automatiquement
            }
        });

        /* ============================================================
           SOUMISSION CONNEXION
           ============================================================ */
        const loginForm = document.getElementById('login-form');
        if (loginForm) {
            loginForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                const btn = document.getElementById('login-btn');
                const alertBox = document.getElementById('login-alert');
                const email = document.getElementById('login-email').value.trim().toLowerCase();
                const password = document.getElementById('login-password').value;

                alertBox.classList.add('hidden');

                if (!email || !password) {
                    alertBox.className = 'alert error';
                    alertBox.innerHTML = 'Veuillez remplir l\'email et le mot de passe.';
                    alertBox.classList.remove('hidden');
                    return;
                }

                if (document.getElementById('remember-me').checked) {
                    localStorage.setItem('remembered_email', email);
                } else {
                    localStorage.removeItem('remembered_email');
                }

                btn.querySelector('.btn-text').classList.add('hidden');
                btn.querySelector('.loader').classList.remove('hidden');

                try {
                    const response = await fetch('../api/auth/login.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ email, password, school_id: 1 })
                    });
                    const data = await response.json();
                    if (data.success) {
                        alertBox.className = 'alert success';
                        alertBox.innerHTML = 'Connexion réussie ! Redirection...';
                        alertBox.classList.remove('hidden');
                        setTimeout(() => { window.location.href = '../' + data.redirect; }, 600);
                    } else {
                        alertBox.className = 'alert error';
                        alertBox.innerHTML = data.error || 'Identifiants invalides.';
                        alertBox.classList.remove('hidden');
                    }
                } catch (error) {
                    alertBox.className = 'alert error';
                    alertBox.innerHTML = 'Serveur PHP non détecté ou identifiants invalides.';
                    alertBox.classList.remove('hidden');
                } finally {
                    btn.querySelector('.btn-text').classList.remove('hidden');
                    btn.querySelector('.loader').classList.add('hidden');
                }
            });
        }

        /* ============================================================
           SOUMISSION INSCRIPTION
           ============================================================ */
        const registerForm = document.getElementById('register-form');
        if (registerForm) {
            registerForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                const btn = document.getElementById('register-btn');
                const alertBox = document.getElementById('register-alert');

                const payload = {
                    school_id: parseInt(document.getElementById('reg-school').value, 10) || 0,
                    nom: document.getElementById('reg-nom').value.trim(),
                    prenom: document.getElementById('reg-prenom').value.trim(),
                    email: document.getElementById('reg-email').value.trim().toLowerCase(),
                    telephone: document.getElementById('reg-telephone').value.trim(),
                    role: document.getElementById('reg-role').value,
                    password: document.getElementById('reg-password').value
                };

                if (payload.role === 'ENSEIGNANT') {
                    payload.specialty = document.getElementById('reg-specialty')?.value.trim() || null;
                } else if (payload.role === 'PARENT') {
                    payload.relationship = document.getElementById('reg-relationship')?.value || 'PERE';
                    payload.adresse = document.getElementById('reg-adresse')?.value.trim() || '';
                    payload.eleve_nom = document.getElementById('reg-eleve-nom')?.value.trim() || '';
                    payload.eleve_prenom = document.getElementById('reg-eleve-prenom')?.value.trim() || '';
                    payload.date_naissance = document.getElementById('reg-eleve-dob')?.value || '';
                    payload.lieu_naissance = document.getElementById('reg-eleve-lieu')?.value.trim() || '';
                    payload.sexe = document.getElementById('reg-eleve-sexe')?.value || 'M';
                    payload.niveau = document.getElementById('reg-eleve-niveau')?.value || 'PRIMAIRE_CP';
                    payload.annee_scolaire = document.getElementById('reg-annee-scolaire')?.value.trim() || '2026-2027';
                    payload.medical = document.getElementById('reg-medical')?.value.trim() || 'Aucun';
                }

                const errors = [];
                if (!payload.nom || !payload.prenom) errors.push("Nom et prénom requis.");
                if (!payload.school_id) errors.push("Choisissez votre établissement.");
                if (!payload.email) errors.push("Email requis.");
                if (!payload.telephone) errors.push("Téléphone requis.");
                if (!payload.password || payload.password.length < 8) errors.push("Mot de passe : 8 caractères minimum.");
                if (payload.role === 'PARENT' && (!payload.eleve_nom || !payload.eleve_prenom || !payload.date_naissance)) {
                    errors.push("État civil complet de l'élève requis.");
                }

                if (errors.length) {
                    alertBox.className = 'alert error';
                    alertBox.innerHTML = errors.join('<br>');
                    alertBox.classList.remove('hidden');
                    return;
                }

                btn.querySelector('.btn-text').classList.add('hidden');
                btn.querySelector('.loader').classList.remove('hidden');
                alertBox.classList.add('hidden');

                try {
                    const response = await fetch('../api/auth/register.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    });
                    const data = await response.json();
                    if (data.success) {
                        alertBox.className = 'alert success';
                        alertBox.innerHTML = data.message || "1ère inscription enregistrée. En attente de validation par l'administrateur.";
                        alertBox.classList.remove('hidden');
                        registerForm.reset();
                        updateRoleFields('PARENT');
                    } else {
                        alertBox.className = 'alert error';
                        alertBox.innerHTML = data.error || "Erreur lors de l'inscription.";
                        alertBox.classList.remove('hidden');
                    }
                } catch (err) {
                    alertBox.className = 'alert error';
                    alertBox.innerHTML = "Serveur injoignable. Votre inscription n'a pas été enregistrée.";
                    alertBox.classList.remove('hidden');
                } finally {
                    btn.querySelector('.btn-text').classList.remove('hidden');
                    btn.querySelector('.loader').classList.add('hidden');
                }
            });
        }

        /* ============================================================
           CONTACT
           ============================================================ */
        const forgotForm = document.getElementById('forgot-form');
        if (forgotForm) {
            forgotForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const email = document.getElementById('forgot-email').value.trim();
                if (!email) return;
                fetch('../api/auth/forgot_password.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email }) })
                    .then(r => r.json().catch(() => ({ success: false })))
                    .then(d => {
                        showToast(d.success ? (d.message || 'Si un compte correspond, un lien vient d\'être envoyé.') : (d.error || 'Une erreur est survenue.'), d.success ? 'success' : 'error');
                        if (d.success) { document.getElementById('forgot-modal').classList.remove('active'); forgotForm.reset(); }
                    })
                    .catch(() => showToast('Connexion impossible.', 'error'));
            });
        }
        const contactForm = document.getElementById('contact-form');
        if (contactForm) {
            contactForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const btn = this.querySelector('.btn-primary');
                btn.querySelector('.btn-text').classList.add('hidden');
                btn.querySelector('.loader').classList.remove('hidden');
                const form = this, alertBox = document.getElementById('contact-alert');
                const done = (ok, msg) => {
                    alertBox.textContent = msg; alertBox.className = 'alert ' + (ok ? 'success' : 'error'); alertBox.classList.remove('hidden');
                    btn.querySelector('.btn-text').classList.remove('hidden'); btn.querySelector('.loader').classList.add('hidden');
                    if (ok) form.reset();
                };
                fetch('../api/contact.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({
                    nom: document.getElementById('contact-name').value.trim(), email: document.getElementById('contact-email').value.trim(),
                    message: document.getElementById('contact-message').value.trim(), school_id: 1 }) })
                    .then(r => r.json().catch(() => ({ success: false, error: 'Réponse invalide du serveur.' })))
                    .then(d => done(!!d.success, d.success ? (d.message || 'Message envoyé !') : (d.error || "Impossible d'envoyer le message.")))
                    .catch(() => done(false, 'Connexion impossible. Réessayez plus tard.'));
            });
        }
    </script>
</body>
</html>
