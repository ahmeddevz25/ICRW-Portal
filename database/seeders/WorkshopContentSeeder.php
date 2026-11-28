<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\WorkshopCategory;
use App\Models\Workshop;
use App\Models\CurriculumTopic;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Str;

class WorkshopContentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminUser   = User::where('email', 'admin@icrw.net')->first() ?? User::first();
        $syrrinaUser = User::where('email', 'syrrina@icrw.net')->first() ?? $adminUser;
        $amberUser   = User::where('email', 'amber@icrw.net')->first() ?? $adminUser;
        $adminId     = $adminUser ? $adminUser->id : 1;

        // 1. Seed Categories
        $categoriesData = [
            [
                'name'        => 'Creative Writing & Poetics',
                'slug'        => 'creative',
                'icon'        => 'fa-feather-pointed',
                'color_class' => 'stream-pill-creative',
                'description' => 'Specialized masterclasses in Creative Writing, Poetics, Scriptwriting & Calligraphy.',
                'sort_order'  => 1,
            ],
            [
                'name'        => 'Academic & Research Writing',
                'slug'        => 'academic',
                'icon'        => 'fa-book-bookmark',
                'color_class' => 'stream-pill-academic',
                'description' => 'Specialized masterclasses in Research Articles, Qualitative & Quantitative Methodology.',
                'sort_order'  => 2,
            ],
            [
                'name'        => 'Professional & Digital Writing',
                'slug'        => 'professional',
                'icon'        => 'fa-pen-nib',
                'color_class' => 'stream-pill-professional',
                'description' => 'Specialized masterclasses in Publishing, Ecocriticism & South Asian Literature.',
                'sort_order'  => 3,
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = WorkshopCategory::updateOrCreate(
                ['slug' => $cat['slug']],
                $cat
            );
        }

        // 2. Seed 12 Complete Workshops
        $workshopsData = [
            // Creative Writing & Poetics
            [
                'code'          => 'WS-CW01',
                'category_slug' => 'creative',
                'type'          => 'Dramatic Arts & Screenwriting',
                'title'         => 'Drama and Screenplaywriting',
                'schedule'      => 'Tuesday • 7:00 PM PKT',
                'duration'      => '2-Hour Live Interactive Masterclass',
                'seats'         => 20,
                'fee'           => 3500.00,
                'is_featured'   => true,
                'cover_image'   => 'index/images/custom/track_creative.jpg',
                'lead'          => 'Master scriptwriting craft: three-act dramatic structure, loglines, character arcs, scene beats, and industry formatting.',
                'overview'      => '<p>Screenwriting and dramatic playwriting are distinct narrative disciplines that require storytelling through visual action, dramatic conflict, and authentic dialogue. In this intensive live masterclass, participants dissect the fundamental anatomy of compelling dramatic stories for stage and screen.</p><p>From crafting an irresistible one-sentence logline to mapping high-stakes character goals and subtext-driven scene reversals, this clinic equips writers with the tools demanded by contemporary producers, theatrical directors, and script competitions.</p>',
                'modules'       => [
                    ['num' => 'Module 01', 'title' => 'Dramatic Premise, Core Conflict & Three-Act Architecture', 'desc' => 'Deconstructing the inciting incident, plot point reversals, midpoint escalation, climax execution, and formatting the professional pitch logline.'],
                    ['num' => 'Module 02', 'title' => 'Character Psychology, Motivation & Dramatic Arcs', 'desc' => 'Internal flaws vs external goals, high-stakes antagonistic forces, secondary character economy, and avoiding flat archetype traps.'],
                    ['num' => 'Module 03', 'title' => 'Scene Beats, Micro-Tension & Subtext Dialogue', 'desc' => 'Structuring scenes that advance story momentum, writing dialogue that reveals hidden motivations, and eliminating unnecessary exposition dumping.'],
                    ['num' => 'Module 04', 'title' => 'Industry Screenplay Formatting & Script Pitching', 'desc' => 'Standard industry screenplay typography (Final Draft guidelines), script reader expectations, query letters, and protecting creative intellectual property.']
                ],
                'outcomes'      => [
                    'Complete mastery of 3-Act and Sequence dramatic storytelling models.',
                    'Ability to write tension-driven dialogue with rich psychological subtext.',
                    'Creation of a submission-ready 1-page treatment and logline bible.',
                    'Fluency with standard international screenplay formatting conventions.'
                ],
                'audience'      => '<p>This masterclass is designed for aspiring playwrights, screenwriters, creative literature students, narrative novelists transitioning to visual media, and storytellers eager to learn dramatic structural discipline.</p>'
            ],
            [
                'code'          => 'WS-CW02',
                'category_slug' => 'creative',
                'type'          => 'Fiction Clinic',
                'title'         => 'Short Story Writing',
                'schedule'      => 'Saturday • 7:30 PM PKT',
                'duration'      => '2-Hour Live Interactive Masterclass',
                'seats'         => 20,
                'fee'           => 3500.00,
                'is_featured'   => true,
                'cover_image'   => 'index/images/custom/track_creative.jpg',
                'lead'          => 'Developing compelling premise, narrative pacing, character economy, dynamic conflict, and ending resonance in modern short fiction.',
                'overview'      => '<p>The contemporary short story demands intense concentration of imagery, swift emotional calibration, and thematic depth within an economical word count. This intensive masterclass guides writers through the delicate mechanics of flash fiction, traditional short narratives, and anthology submissions.</p>',
                'modules'       => [
                    ['num' => 'Module 01', 'title' => 'The Inciting Flash & Narrative Economy', 'desc' => 'Hooking the reader from line one, avoiding slow exposition, and establishing immediate narrative stakes.'],
                    ['num' => 'Module 02', 'title' => 'Point of View (POV) & Psychic Distance', 'desc' => 'Choosing first, close-third, or omniscient perspectives and maintaining unbroken tonal consistency.'],
                    ['num' => 'Module 03', 'title' => 'Subtext, Symbols & Emotional Climax', 'desc' => 'Using physical objects as emotional metaphors and writing endings that reverberate without forced morality.'],
                    ['num' => 'Module 04', 'title' => 'Literary Magazines & Submission Protocols', 'desc' => 'Targeting top-tier literary journals, formatting manuscripts to standard guidelines, and writing effective cover notes.']
                ],
                'outcomes'      => [
                    'Completion of a polished 1,500-to-3,000 word short story draft.',
                    'Sharp eye for prose economy, eliminating unnecessary adjectives and filler sentences.',
                    'Understanding of the global literary journal landscape and submission cycle.'
                ],
                'audience'      => '<p>Fiction writers, creative writing graduates, and novelists seeking to master the discipline of concise narrative craft.</p>'
            ],
            [
                'code'          => 'WS-CW03',
                'category_slug' => 'creative',
                'type'          => 'Poetry Masterclass',
                'title'         => 'Poetry English',
                'schedule'      => 'Sunday • 6:00 PM PKT',
                'duration'      => '90-Min Live Masterclass',
                'seats'         => 20,
                'fee'           => 3000.00,
                'is_featured'   => false,
                'cover_image'   => 'index/images/custom/track_creative.jpg',
                'lead'          => 'Sonnets, free verse cadence, striking metaphor construction, sonic imagery, and modern anglophone poetic movements.',
                'overview'      => '<p>Explore contemporary anglophone poetics through an intensive examination of sonic texture, rhythm, enjambment, and original metaphorical invention.</p>',
                'modules'       => [
                    ['num' => 'Module 01', 'title' => 'The Sonic Architecture of Free Verse', 'desc' => 'Line breaks, musicality without rigid metre, assonance, and rhythmic pacing.'],
                    ['num' => 'Module 02', 'title' => 'Radical Metaphor & Sensory Precision', 'desc' => 'Moving beyond cliches to generate striking, original comparisons that startle and illuminate.'],
                    ['num' => 'Module 03', 'title' => 'Received Forms in Modern Guise', 'desc' => 'Reimagining the sonnet, villanelle, and pantoum for 21st-century themes.'],
                    ['num' => 'Module 04', 'title' => 'Chapbook Assembling & Journal Querying', 'desc' => 'Curating a coherent thematic sequence of poems for publication.']
                ],
                'outcomes'      => [
                    'Mastery of line-break mechanics and breath control in contemporary poetry.',
                    'Ability to edit own drafts with ruthless aesthetic detachment.',
                    'Clear strategy for entering major international poetry awards and journal submissions.'
                ],
                'audience'      => '<p>Poets, lyricists, English literature enthusiasts, and prose writers seeking to enhance their metaphorical sensitivity.</p>'
            ],
            [
                'code'          => 'WS-CW04',
                'category_slug' => 'creative',
                'type'          => 'Urdu Poetics',
                'title'         => 'Poetry Urdu (اردو شاعری)',
                'schedule'      => 'Friday • 8:00 PM PKT',
                'duration'      => '2-Hour Live Masterclass',
                'seats'         => 25,
                'fee'           => 3000.00,
                'is_featured'   => false,
                'cover_image'   => 'index/images/custom/track_creative.jpg',
                'lead'          => 'The classical and modern traditions of Urdu verse: bahr, radif, qafiya, ghazal architecture, and modern nazm aesthetics.',
                'overview'      => '<p>A masterclass exploring classical and progressive Urdu poetics: from Mir and Ghalib to Faiz, Rashid, and contemporary voices.</p>',
                'modules'       => [
                    ['num' => 'Module 01', 'title' => 'بحر اور عروض کے بنیادی اصول', 'desc' => 'Understanding poetic metre, taqtee, and rhythmic balance in classical Urdu.'],
                    ['num' => 'Module 02', 'title' => 'غزل کی ساخت: ردیف، قافیہ اور مطلع', 'desc' => 'The delicate symmetry of couplets (she\'r) and preserving thematic independence.'],
                    ['num' => 'Module 03', 'title' => 'جدید نظم اور علامتی شاعری', 'desc' => 'Free verse, symbolic narratives, and socio-political themes in modern Urdu.'],
                    ['num' => 'Module 04', 'title' => 'اصلاحِ سخن اور تلفظ کی درستگی', 'desc' => 'Self-correction techniques, linguistic nuances, and classical diction.']
                ],
                'outcomes'      => [
                    'Ability to identify and compose within major traditional metres.',
                    'Deep appreciation for classical Urdu idioms and stylistic traditions.',
                    'Techniques for refining ghazals and modern nazms.'
                ],
                'audience'      => '<p>Urdu literature students, aspiring poets, and literary enthusiasts keen on mastering classical prosody.</p>'
            ],
            [
                'code'          => 'WS-CW05',
                'category_slug' => 'creative',
                'type'          => 'Artistic Penmanship',
                'title'         => 'Calligraphy & Traditional Lettering',
                'schedule'      => 'Saturday • 3:00 PM PKT',
                'duration'      => '2-Hour Hands-On Clinic',
                'seats'         => 15,
                'fee'           => 3500.00,
                'is_featured'   => false,
                'cover_image'   => 'index/images/custom/track_creative.jpg',
                'lead'          => 'The tactile art of beautiful lettering: classical pen angles, stroke anatomy, manuscript aesthetics, and creative visual typography.',
                'overview'      => '<p>Discover the physical and artistic relationship between ink, pen, and paper. Learn classical lettering rules and modern creative penmanship.</p>',
                'modules'       => [
                    ['num' => 'Module 01', 'title' => 'Grip, Pen Angles & Tool Anatomy', 'desc' => 'Selecting nibs, inks, papers, and mastering arm movements.'],
                    ['num' => 'Module 02', 'title' => 'Foundational Letterforms & Spacing', 'desc' => 'Constructing upper and lowercase alphabets with geometric rhythm.'],
                    ['num' => 'Module 03', 'title' => 'Flourishes, Ligatures & Balance', 'desc' => 'Decorative accents that elevate a written page without clutter.'],
                    ['num' => 'Module 04', 'title' => 'Creative Application & Manuscript Art', 'desc' => 'Designing quotes, certificates, book covers, and personal stationery.']
                ],
                'outcomes'      => [
                    'Confident handling of traditional calligraphy tools.',
                    'Consistent execution of elegant, proportional script.',
                    'Creation of a completed calligraphy artwork project.'
                ],
                'audience'      => '<p>Visual artists, designers, book lovers, and anyone seeking meditative creative practice through traditional ink lettering.</p>'
            ],

            // Academic & Research Writing
            [
                'code'          => 'WS-AR01',
                'category_slug' => 'academic',
                'type'          => 'Research Masterclass',
                'title'         => 'How to Write a Research Article',
                'schedule'      => 'Saturday • 4:00 PM PKT',
                'duration'      => '2-Hour Live Masterclass',
                'seats'         => 25,
                'fee'           => 4000.00,
                'is_featured'   => true,
                'cover_image'   => 'index/images/custom/track_academic.jpg',
                'lead'          => 'From thesis statement to conclusion: abstract drafting, IMRaD structure, peer-reviewed journal submission guidelines, and literature synthesis.',
                'overview'      => '<p>Publishing in indexed, peer-reviewed international journals requires understanding what editors and reviewers demand. This masterclass deconstructs the IMRaD structure (Introduction, Methods, Results, and Discussion) with real case studies.</p>',
                'modules'       => [
                    ['num' => 'Module 01', 'title' => 'Research Gap, Problem Formulation & Thesis', 'desc' => 'Articulating an authentic contribution to existing scholarly conversations.'],
                    ['num' => 'Module 02', 'title' => 'The IMRaD Architecture & Section Breakdown', 'desc' => 'Drafting each section with appropriate academic tone, precision, and hedging.'],
                    ['num' => 'Module 03', 'title' => 'Synthesis Matrices & Paraphrasing Ethics', 'desc' => 'Integrating sources smoothly while ensuring complete plagiarism prevention.'],
                    ['num' => 'Module 04', 'title' => 'Navigating Peer Review & Responding to Referees', 'desc' => 'Writing rebuttal letters that satisfy peer reviewers and journal editors.']
                ],
                'outcomes'      => [
                    'Complete template for drafting an indexable journal manuscript.',
                    'Clear understanding of Scopus, Web of Science, and HEC indexing requirements.',
                    'Techniques to avoid desk-rejections by international editors.'
                ],
                'audience'      => '<p>MPhil/PhD scholars, university faculty, postgraduates, and researchers in humanities and social sciences.</p>'
            ],
            [
                'code'          => 'WS-AR02',
                'category_slug' => 'academic',
                'type'          => 'Methodology Clinic',
                'title'         => 'Qualitative Research in Linguistics',
                'schedule'      => 'Tuesday • 6:00 PM PKT',
                'duration'      => '2-Hour Live Masterclass',
                'seats'         => 25,
                'fee'           => 4000.00,
                'is_featured'   => false,
                'cover_image'   => 'index/images/custom/track_academic.jpg',
                'lead'          => 'Discourse analysis (CDA), conversational transcripts, corpus-assisted qualitative analysis, and linguistic data coding frameworks.',
                'overview'      => '<p>A methodological dive into Critical Discourse Analysis (Fairclough, van Dijk), corpus linguistics tools, conversational analysis transcripts, and qualitative coding.</p>',
                'modules'       => [
                    ['num' => 'Module 01', 'title' => 'Critical Discourse Analysis (CDA) Frameworks', 'desc' => 'Analyzing power, ideology, and hegemony in media and political speech.'],
                    ['num' => 'Module 02', 'title' => 'Corpus-Assisted Qualitative Linguistics', 'desc' => 'Using concordance tools to support qualitative thematic interpretations.'],
                    ['num' => 'Module 03', 'title' => 'Jeffersonian Transcription & Conversational Data', 'desc' => 'Transcribing natural speech, pauses, overlaps, and interactional markers.'],
                    ['num' => 'Module 04', 'title' => 'Thematic Coding & NVivo Qualitative Workflows', 'desc' => 'Generating rigorous codes, themes, and methodological audit trails.']
                ],
                'outcomes'      => [
                    'Ability to design a robust qualitative linguistics research proposal.',
                    'Hands-on familiarity with transcription protocols and coding software.',
                    'Mastery of linking linguistic evidence directly to theoretical claims.'
                ],
                'audience'      => '<p>Applied linguistics researchers, English language educators, and qualitative social scientists.</p>'
            ],
            [
                'code'          => 'WS-AR03',
                'category_slug' => 'academic',
                'type'          => 'Scholarly Clinic',
                'title'         => 'Qualitative Research in Literature',
                'schedule'      => 'Friday • 5:00 PM PKT',
                'duration'      => '2-Hour Live Masterclass',
                'seats'         => 25,
                'fee'           => 4000.00,
                'is_featured'   => false,
                'cover_image'   => 'index/images/custom/track_academic.jpg',
                'lead'          => 'Textual hermeneutics, thematic literary analysis, archival methodologies, and qualitative theoretical frameworks for humanities research.',
                'overview'      => '<p>How do we construct rigorous academic arguments in literary studies? This seminar explores theoretical lens application, close reading, textual hermeneutics, and archival interrogation.</p>',
                'modules'       => [
                    ['num' => 'Module 01', 'title' => 'Theoretical Framework Selection', 'desc' => 'Applying Postcolonial, Feminist, Eco-critical, or Psychoanalytic lenses.'],
                    ['num' => 'Module 02', 'title' => 'Close Reading vs Distant Reading', 'desc' => 'Extracting subtle ideological patterns from syntax, metaphor, and structure.'],
                    ['num' => 'Module 03', 'title' => 'Archival Research & Historical Contextualization', 'desc' => 'Working with primary manuscripts, colonial archives, and historical documents.'],
                    ['num' => 'Module 04', 'title' => 'Structuring the Literary Dissertation Chapter', 'desc' => 'Organizing complex theoretical arguments into cohesive chapters.']
                ],
                'outcomes'      => [
                    'Techniques to formulate compelling, original literary research questions.',
                    'Ability to synthesize primary literary evidence with complex literary theory.',
                    'Guidance on submitting to MLA, Cambridge, and Oxford literary journals.'
                ],
                'audience'      => '<p>Literature postgraduates, doctoral candidates, and humanities professors aiming to elevate their scholarly writing.</p>'
            ],
            [
                'code'          => 'WS-AR04',
                'category_slug' => 'academic',
                'type'          => 'Research Fundamentals',
                'title'         => 'What is Quantitative Research',
                'schedule'      => 'Wednesday • 7:00 PM PKT',
                'duration'      => '2-Hour Live Masterclass',
                'seats'         => 30,
                'fee'           => 3500.00,
                'is_featured'   => false,
                'cover_image'   => 'index/images/custom/track_academic.jpg',
                'lead'          => 'Formulating hypotheses, survey research design, variables and measurement scales, statistical significance, and empirical data reporting.',
                'overview'      => '<p>Demystifying numbers for humanities and social sciences scholars. Learn the essentials of survey instruments, Likert scales, sampling, and interpreting statistical results with clarity.</p>',
                'modules'       => [
                    ['num' => 'Module 01', 'title' => 'Variables, Hypotheses & Research Questions', 'desc' => 'Defining independent, dependent, and confounding variables precisely.'],
                    ['num' => 'Module 02', 'title' => 'Survey Instrument Design & Reliability', 'desc' => 'Constructing valid questions, Cronbach\'s alpha, and pilot testing.'],
                    ['num' => 'Module 03', 'title' => 'Basic Statistical Concepts (p-values, Correlation, Regression)', 'desc' => 'Understanding what data actually means without fear of math.'],
                    ['num' => 'Module 04', 'title' => 'Presenting Quantitative Findings in APA Style', 'desc' => 'Formatting tables, graphs, and discussing empirical findings.']
                ],
                'outcomes'      => [
                    'Ability to evaluate and design quantitative surveys with confidence.',
                    'Fluency in reading and interpreting quantitative literature in your field.',
                    'Skills to collaborate on mixed-methods interdisciplinary projects.'
                ],
                'audience'      => '<p>Humanities students looking to incorporate mixed-methods, educationists, and social researchers.</p>'
            ],

            // Professional & Digital Writing
            [
                'code'          => 'WS-PD01',
                'category_slug' => 'professional',
                'type'          => 'Publishing Masterclass',
                'title'         => 'How to Get Published',
                'schedule'      => 'Sunday • 5:00 PM PKT',
                'duration'      => '2-Hour Live Masterclass',
                'seats'         => 30,
                'fee'           => 4000.00,
                'is_featured'   => true,
                'cover_image'   => 'index/images/custom/track_professional.jpg',
                'lead'          => 'Query letters, literary agents, book proposals, copyright registration, university presses, and navigating publisher contracts.',
                'overview'      => '<p>A practical, behind-the-scenes masterclass covering how traditional publishing houses (Bloomsbury, Routledge, Penguin, Oxford) and literary agents evaluate manuscripts.</p>',
                'modules'       => [
                    ['num' => 'Module 01', 'title' => 'The Query Letter & Synopsis Bible', 'desc' => 'Crafting the single-page pitch that captures busy literary agents and acquisition editors.'],
                    ['num' => 'Module 02', 'title' => 'The Academic & Non-Fiction Book Proposal', 'desc' => 'Chapter outlines, market comparison tables, and target audience analysis.'],
                    ['num' => 'Module 03', 'title' => 'Understanding Publishing Contracts & Royalties', 'desc' => 'Advances, copyright assignment, subsidiary rights, and red-flag clauses.'],
                    ['num' => 'Module 04', 'title' => 'Author Platform & Book Launch Strategy', 'desc' => 'Building your scholarly or literary presence before and after publication.']
                ],
                'outcomes'      => [
                    'Creation of an agent-ready query letter and project synopsis.',
                    'Knowledge of the differences between academic, trade, and hybrid presses.',
                    'Confidence to negotiate contracts and protect intellectual property.'
                ],
                'audience'      => '<p>Novelists, academic authors, non-fiction writers, and researchers with completed manuscripts ready for publication.</p>'
            ],
            [
                'code'          => 'WS-PD02',
                'category_slug' => 'professional',
                'type'          => 'Literary Theory Clinic',
                'title'         => 'Ecocriticism & Environmental Humanities',
                'schedule'      => 'Wednesday • 6:30 PM PKT',
                'duration'      => '90-Min Live Masterclass',
                'seats'         => 25,
                'fee'           => 3500.00,
                'is_featured'   => false,
                'cover_image'   => 'index/images/custom/track_professional.jpg',
                'lead'          => 'Critical study of literature and the environment: Anthropocene narratives, eco-justice, climate fiction (Cli-Fi), and nature in prose.',
                'overview'      => '<p>Explore one of the fastest-growing areas in interdisciplinary humanities. Learn how literature critiques climate collapse, indigenous ecologies, and human-nature relations.</p>',
                'modules'       => [
                    ['num' => 'Module 01', 'title' => 'Foundations of Ecocriticism & Nature Writing', 'desc' => 'From Romantic pastoralism to dark ecology and Anthropocene theory.'],
                    ['num' => 'Module 02', 'title' => 'Climate Fiction (Cli-Fi) & Speculative Futures', 'desc' => 'Analyzing narrative strategies in global environmental storytelling.'],
                    ['num' => 'Module 03', 'title' => 'Postcolonial Ecologies & Environmental Justice', 'desc' => 'Resource extraction, water wars, and environmental racism in the Global South.'],
                    ['num' => 'Module 04', 'title' => 'Writing Nature Essays & Eco-Poetics', 'desc' => 'Techniques for observing landscapes and crafting evocative eco-centric prose.']
                ],
                'outcomes'      => [
                    'Comprehensive theoretical toolkit in environmental literary theory.',
                    'Skills to craft compelling essays on environmental and climate themes.',
                    'Strategies for publishing in specialized environmental humanities journals.'
                ],
                'audience'      => '<p>Literary scholars, environmental activists, science writers, and creative non-fiction essayists.</p>'
            ],
            [
                'code'          => 'WS-PD03',
                'category_slug' => 'professional',
                'type'          => 'Scholarly Masterclass',
                'title'         => 'South Asian Literature: Themes & Canons',
                'schedule'      => 'Thursday • 6:00 PM PKT',
                'duration'      => '2-Hour Live Masterclass',
                'seats'         => 30,
                'fee'           => 4000.00,
                'is_featured'   => false,
                'cover_image'   => 'index/images/custom/track_professional.jpg',
                'lead'          => 'Partition literature, diasporic identity, linguistic hybridity, gender politics, and decolonizing literary theory in regional anglophone prose.',
                'overview'      => '<p>Led by faculty with extensive research publication in partition archives and postcolonial poetics (including *Dialogue on Partition*, Bloomsbury), this seminar explores how South Asian writers negotiate borders, historical trauma, gender, and hybrid linguistic idiom.</p>',
                'modules'       => [
                    ['num' => 'Module 01', 'title' => '1947 Partition Literature & The Poetics of Traumatic Memory', 'desc' => 'Deconstructing border crossings, communal rupture, and oral history archives in Sidhwa, Khushwant Singh, and Manto.'],
                    ['num' => 'Module 02', 'title' => 'Diasporic Dislocation, Hybridity & Third Space Identities', 'desc' => 'Exploring postcolonial theories through novels by Mohsin Hamid, Kamila Shamsie, and Jhumpa Lahiri.'],
                    ['num' => 'Module 03', 'title' => 'Linguistic Subversion: Chutnification & The Regional Idiom', 'desc' => 'How South Asian writers decolonize the English language through vernacular cadencing and localized idioms.'],
                    ['num' => 'Module 04', 'title' => 'Publishing Research on South Asian Literature Globally', 'desc' => 'Identifying key academic journals, writing conference abstracts for NeMLA/ACLALS, and formulating dissertation topics.']
                ],
                'outcomes'      => [
                    'In-depth critical understanding of major South Asian literary movements.',
                    'Competence in applying postcolonial theory to 20th and 21st-century fiction.',
                    'Techniques to analyze partition trauma and diasporic narrative strategies.',
                    'Clear framework for crafting research papers for international peer review.'
                ],
                'audience'      => '<p>Postgraduate students in English and Comparative Literature, cultural studies researchers, South Asian history scholars, and avid readers of regional fiction.</p>'
            ],
        ];

        // Seed the 12 Permanent Curriculum Topics / Academic Services
        $topicOrder = 1;
        foreach ($workshopsData as $data) {
            $category = $categories[$data['category_slug']] ?? null;
            if (!$category) continue;

            $slug = Str::slug($data['title']);

            CurriculumTopic::updateOrCreate(
                ['code' => $data['code']],
                [
                    'category_id'    => $category->id,
                    'code'           => $data['code'],
                    'title'          => $data['title'],
                    'slug'           => $slug,
                    'topic_type'     => $data['type'],
                    'lead_summary'   => $data['lead'],
                    'overview'       => $data['overview'],
                    'cover_image'    => $data['cover_image'],
                    'schedule_label' => $data['schedule'],
                    'duration_label' => $data['duration'],
                    'seats_label'    => 'Limited to ' . $data['seats'] . ' Seats',
                    'modules'        => $data['modules'],
                    'outcomes'       => $data['outcomes'],
                    'audience'       => $data['audience'],
                    'sort_order'     => $topicOrder++,
                    'is_active'      => true,
                ]
            );
        }

        // Seed Featured Upcoming Live Workshops on Zoom (Home Page Spotlight)
        $upcomingWorkshopsData = [
            [
                'category_id'           => $categories['academic']->id,
                'created_by'            => $syrrinaUser ? $syrrinaUser->id : $adminId,
                'instructor_name'       => 'Dr. Syrrina Ahsan Ali Haque',
                'instructor_title'      => 'CEO & Founder • Postdoc Fellow (USA)',
                'instructor_avatar'     => 'index/assets/faculty_syrrina.jpg',
                'code'                  => 'WS-LIVE-AR01',
                'title'                 => 'Systematic Literature Review & Synthesis Matrices',
                'slug'                  => 'systematic-literature-review-and-synthesis-matrices',
                'workshop_type'         => 'Academic Research Clinic',
                'lead_summary'          => 'Build PRISMA-compliant search flows, thematic coding spreadsheets, and synthesize hundreds of academic papers into coherent scholarly arguments with published mentor critique.',
                'cover_image'           => 'index/images/custom/track_academic.jpg',
                'schedule_time'         => 'Sunday • 3:00 PM – 5:00 PM PKT',
                'duration'              => '120-Min Live Intensive',
                'fee'                   => 3500.00,
                'total_seats'           => 25,
                'seat_progress_percent' => '64%',
                'venue_or_link'         => 'Live Interactive Zoom Room',
                'zoom_link'             => 'https://zoom.us/j/9876543210',
                'zoom_passcode'         => 'ICRW-ACAD26',
                'takeaways'             => [
                    'PRISMA-Compliant Search Protocols',
                    'Live Review of Draft Synthesis Tables',
                    'Excel Synthesis & Thematic Templates',
                    'Verifiable ICRW Completion Certificate',
                ],
                'is_featured'           => true,
                'is_active'             => true,
                'status'                => 'upcoming',
            ],
            [
                'category_id'           => $categories['creative']->id,
                'created_by'            => $syrrinaUser ? $syrrinaUser->id : $adminId,
                'instructor_name'       => 'Dr. Syrrina Ahsan Ali Haque',
                'instructor_title'      => 'CEO & Founder • Postdoc Fellow (USA)',
                'instructor_avatar'     => 'index/assets/faculty_syrrina.jpg',
                'code'                  => 'WS-LIVE-CW01',
                'title'                 => 'Fiction Architecture & Scene Psychology',
                'slug'                  => 'fiction-architecture-and-scene-psychology',
                'workshop_type'         => 'Creative Writing Masterclass',
                'lead_summary'          => 'An intensive 2-hour craft masterclass designed to elevate narrative pacing, scene-by-scene conflict dynamics, and subtextual tension. Bring your current opening pages for live line-by-line critique.',
                'cover_image'           => 'index/images/custom/track_creative.jpg',
                'schedule_time'         => 'Saturday • 8:00 PM – 10:00 PM PKT',
                'duration'              => '120-Min Live Intensive',
                'fee'                   => 3500.00,
                'total_seats'           => 25,
                'seat_progress_percent' => '72%',
                'venue_or_link'         => 'Live Interactive Zoom Room',
                'zoom_link'             => 'https://zoom.us/j/9876543211',
                'zoom_passcode'         => 'ICRW-CW26',
                'takeaways'             => [
                    'Three-Act Structure & Dynamic Scene Pacing',
                    'Direct Line-by-Line Manuscript Critique',
                    'Downloadable Scene Matrix & Prompt Kit',
                    'Verifiable ICRW Completion Certificate',
                ],
                'is_featured'           => true,
                'is_active'             => true,
                'status'                => 'upcoming',
            ],
            [
                'category_id'           => $categories['professional']->id,
                'created_by'            => $amberUser ? $amberUser->id : $adminId,
                'instructor_name'       => 'Ms. Amber Arif',
                'instructor_title'      => 'Head of ICT, STEM & Assistive Tech • Canada',
                'instructor_avatar'     => 'index/assets/faculty_amber.jpg',
                'code'                  => 'WS-LIVE-PD01',
                'title'                 => 'Inclusive Digital Writing & Assistive AI Workflows',
                'slug'                  => 'inclusive-digital-writing-and-assistive-ai-workflows',
                'workshop_type'         => 'Digital Writing & Tech Masterclass',
                'lead_summary'          => 'Adaptive speech-to-text, cognitive structuring tools, and precision prompts for professional authors, curriculum designers, and digital scholars.',
                'cover_image'           => 'index/images/custom/track_professional.jpg',
                'schedule_time'         => 'Friday • 7:00 PM – 9:00 PM PKT',
                'duration'              => '120-Min Live Intensive',
                'fee'                   => 4000.00,
                'total_seats'           => 20,
                'seat_progress_percent' => '55%',
                'venue_or_link'         => 'Live Interactive Zoom Room',
                'zoom_link'             => 'https://zoom.us/j/9876543212',
                'zoom_passcode'         => 'ICRW-TECH26',
                'takeaways'             => [
                    'Adaptive Speech-to-Text & Cognitive Structuring',
                    'Multimodal Digital Publishing Best Practices',
                    'Prompt Engineering for Scholarly Precision',
                    'Verifiable ICRW Completion Certificate',
                ],
                'is_featured'           => true,
                'is_active'             => true,
                'status'                => 'upcoming',
            ],
        ];

        foreach ($upcomingWorkshopsData as $wsData) {
            Workshop::updateOrCreate(
                ['code' => $wsData['code']],
                $wsData
            );
        }

        // 3. Seed Official Payment Site Settings
        $paymentSettings = [
            'payment_bank_name'         => ['label' => 'Bank Name', 'val' => 'Meezan Bank Limited', 'type' => 'text', 'group' => 'payment'],
            'payment_account_title'     => ['label' => 'Bank Account Title', 'val' => 'Institute of Creative & Research Writing', 'type' => 'text', 'group' => 'payment'],
            'payment_account_number'    => ['label' => 'Bank Account Number', 'val' => '01020304050607', 'type' => 'text', 'group' => 'payment'],
            'payment_iban'              => ['label' => 'Bank IBAN', 'val' => 'PK64MEZN0001020304050607', 'type' => 'text', 'group' => 'payment'],
            'payment_easypaisa_title'   => ['label' => 'Easypaisa Account Title', 'val' => 'ICRW Admissions Office', 'type' => 'text', 'group' => 'payment'],
            'payment_easypaisa_number'  => ['label' => 'Easypaisa Mobile Number', 'val' => '0300-1234567', 'type' => 'text', 'group' => 'payment'],
            'payment_jazzcash_title'    => ['label' => 'JazzCash Account Title', 'val' => 'ICRW Admissions Office', 'type' => 'text', 'group' => 'payment'],
            'payment_jazzcash_number'   => ['label' => 'JazzCash Mobile Number', 'val' => '0301-1234567', 'type' => 'text', 'group' => 'payment'],
            'payment_whatsapp_number'   => ['label' => 'Payment Verification WhatsApp', 'val' => '+92 300 1234567', 'type' => 'text', 'group' => 'payment'],
            'payment_instructions'      => ['label' => 'Student Payment Instructions', 'val' => 'Please transfer the masterclass fee via Online Banking, ATM Transfer, Easypaisa, or JazzCash. Send a screenshot or receipt of the payment confirmation along with your Registration ID via WhatsApp or reply to the email to confirm your live Zoom seat.', 'type' => 'textarea', 'group' => 'payment'],
        ];

        foreach ($paymentSettings as $key => $conf) {
            SiteSetting::firstOrCreate(
                ['key' => $key],
                [
                    'label' => $conf['label'],
                    'value' => $conf['val'],
                    'type'  => $conf['type'],
                    'group' => $conf['group'],
                ]
            );
        }
    }
}
