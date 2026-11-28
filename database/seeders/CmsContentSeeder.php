<?php

namespace Database\Seeders;

use App\Models\CmsPage;
use App\Models\CmsSection;
use App\Models\SiteSetting;
use App\Services\CmsService;
use Illuminate\Database\Seeder;

class CmsContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSiteSettings();
        $this->seedHomePage();
        $this->seedFacultyPage();
        $this->seedWorkshopDetailsPage();

        CmsService::clearAllCache();
    }

    private function seedSiteSettings(): void
    {
        $settings = [
            // General & Branding
            ['group' => 'general', 'key' => 'site_name', 'label' => 'Institute Full Name', 'value' => 'Institute of Creative and Research Writing (ICRW)', 'type' => 'text'],
            ['group' => 'general', 'key' => 'brand_line_1', 'label' => 'Header Brand Line 1', 'value' => 'Institute of Creative', 'type' => 'text'],
            ['group' => 'general', 'key' => 'brand_line_2', 'label' => 'Header Brand Line 2', 'value' => 'and Research Writing', 'type' => 'text'],
            ['group' => 'general', 'key' => 'brand_motto', 'label' => 'Brand Motto / Tagline', 'value' => 'Where Ideas become Words', 'type' => 'text'],
            ['group' => 'general', 'key' => 'site_logo', 'label' => 'Primary Institutional Logo', 'value' => 'index/welcome/logo.png', 'type' => 'image'],
            ['group' => 'general', 'key' => 'site_favicon', 'label' => 'Browser Favicon', 'value' => 'index/welcome/logo.png', 'type' => 'image'],
            ['group' => 'general', 'key' => 'footer_about', 'label' => 'Footer About Description', 'value' => 'An online educational platform dedicated to nurturing creativity, strengthening research skills, and connecting minds across borders. Online | Live & Interactive | Certification Provided.', 'type' => 'textarea'],
            ['group' => 'general', 'key' => 'footer_copyright', 'label' => 'Footer Copyright Notice', 'value' => 'Institute of Creative and Research Writing (ICRW). All Rights Reserved.', 'type' => 'text'],
            ['group' => 'general', 'key' => 'admin_idle_timeout_minutes', 'label' => 'Admin Auto-Logout Idle Limit (Minutes)', 'value' => '15', 'type' => 'text'],

            // Contact & Social
            ['group' => 'contact', 'key' => 'contact_email', 'label' => 'Official Email Address', 'value' => 'icrwofficial@gmail.com', 'type' => 'email'],
            ['group' => 'contact', 'key' => 'contact_phone', 'label' => 'WhatsApp / Phone Display', 'value' => '+92 (300) 123-4279', 'type' => 'text'],
            ['group' => 'contact', 'key' => 'whatsapp_number', 'label' => 'WhatsApp Digits (No + or spaces)', 'value' => '923001234279', 'type' => 'text'],
            ['group' => 'contact', 'key' => 'website_url', 'label' => 'Official Website URL', 'value' => 'https://www.icrw.net', 'type' => 'url'],
            ['group' => 'contact', 'key' => 'website_display', 'label' => 'Website Display Text', 'value' => 'www.icrw.net', 'type' => 'text'],
            ['group' => 'social', 'key' => 'social_facebook', 'label' => 'Facebook Profile URL', 'value' => 'https://www.facebook.com/profile.php?id=61594750606831&sk=directory_intro', 'type' => 'url'],
            ['group' => 'social', 'key' => 'social_instagram', 'label' => 'Instagram Profile URL', 'value' => 'https://www.instagram.com/icrwofficial?igsh=ZDN1bTU2cGl4bzB6', 'type' => 'url'],
            ['group' => 'social', 'key' => 'social_linkedin', 'label' => 'LinkedIn Company URL', 'value' => 'https://www.linkedin.com/company/institute-of-creative-and-research-writing/', 'type' => 'url'],

            // Global SEO & Verification
            ['group' => 'seo', 'key' => 'seo_default_title', 'label' => 'Default Fallback Meta Title', 'value' => 'Institute of Creative and Research Writing (ICRW) | Where Ideas Become Words', 'type' => 'text'],
            ['group' => 'seo', 'key' => 'seo_default_description', 'label' => 'Default Fallback Meta Description', 'value' => 'Institute of Creative and Research Writing (ICRW) — Premier international learning platform offering live interactive cohorts, 1-on-1 manuscript critiques, academic publishing mentorship, and verifiable credentials.', 'type' => 'textarea'],
            ['group' => 'seo', 'key' => 'seo_default_keywords', 'label' => 'Default Meta Keywords', 'value' => 'ICRW, Creative Writing Workshops, Research Writing, Academic Publishing, Live Masterclasses, Dr. Syrrina Ahsan Ali Haque, Manuscript Critique', 'type' => 'textarea'],
            ['group' => 'seo', 'key' => 'seo_default_og_image', 'label' => 'Default Social Share (OG) Image', 'value' => 'index/images/custom/hero_founder_syrrina.jpg', 'type' => 'image'],
            ['group' => 'seo', 'key' => 'google_site_verification', 'label' => 'Google Search Console Verification Code', 'value' => '', 'type' => 'text'],
            ['group' => 'seo', 'key' => 'google_analytics_id', 'label' => 'Google Analytics Measurement ID (G-XXXXXXXX)', 'value' => '', 'type' => 'text'],
        ];

        foreach ($settings as $item) {
            SiteSetting::firstOrCreate(['key' => $item['key']], $item);
        }
    }

    private function seedHomePage(): void
    {
        $page = CmsPage::firstOrCreate(
            ['slug' => 'home'],
            [
                'title'            => 'Home',
                'template'         => 'home',
                'is_active'        => true,
                'is_system'        => true,
                'meta_title'       => 'Institute of Creative and Research Writing (ICRW) | Where Ideas Become Words',
                'meta_description' => 'Institute of Creative and Research Writing (ICRW) — Premier international learning platform offering live interactive cohorts, 1-on-1 manuscript critiques, academic publishing mentorship, and verifiable credentials.',
                'meta_keywords'    => 'ICRW, creative writing workshops, academic research writing, live writing masterclasses, Dr. Syrrina Ahsan Ali Haque, manuscript critique, Zoom workshops',
                'robots'           => 'index, follow',
                'og_title'         => 'Institute of Creative and Research Writing (ICRW) | Live Writing Masterclasses',
                'og_description'   => 'Master creative craft, scholarly research publishing, and professional writing through focused single-session live workshops with published mentors.',
                'og_image'         => 'index/images/custom/hero_founder_syrrina.jpg',
                'schema_type'      => 'EducationalOrganization',
            ]
        );

        $sections = [
            [
                'section_key'           => 'hero_banner',
                'section_type'          => 'hero',
                'name'                  => 'Hero Banner',
                'badge_text'            => 'International Acclaim',
                'title'                 => 'Master the Art of Writing Through Live Interactive Workshops & Masterclasses',
                'subtitle'              => 'The Institute of Creative and Research Writing (ICRW) delivers focused, single-session live workshops and expert literary masterclasses — tailored for emerging storytellers, researchers, and professional communicators with direct mentor feedback.',
                'image'                 => 'index/images/custom/hero_founder_syrrina.jpg',
                'image_alt'             => 'Dr. Syrrina Ahsan Ali Haque - CEO & Founder, Institute of Creative and Research Writing (ICRW)',
                'button_text'           => 'Register',
                'button_link'           => '#register',
                'secondary_button_text' => 'Guest Speakers Policy',
                'secondary_button_link' => '#disclaimer',
                'sort_order'            => 1,
                'data'                  => [
                    'highlight_phrase' => 'Live Interactive Workshops',
                    'founder_name'     => 'Dr. Syrrina Ahsan Ali Haque',
                    'founder_role'     => 'CEO & Founder • Postdoc Fellow (USA)',
                    'award_badge'      => 'Winner',
                    'award_title'      => 'NeMLA Book Award (Boston, USA)',
                    'award_subtitle'   => 'Author of Dialogue on Partition (Bloomsbury Publishing)',
                ],
            ],
            [
                'section_key' => 'academic_streams',
                'section_type'=> 'academic_streams',
                'name'        => 'Three Specialized Writing Streams',
                'badge_text'  => 'Academic Divisions',
                'title'       => 'Three Specialized Writing Streams',
                'subtitle'    => 'Focused, single-session masterclasses and intensive writing clinics designed to elevate creative craft, scholarly publishing standards, and professional communications.',
                'sort_order'  => 2,
                'data'        => [
                    'items' => [
                        [
                            'key'        => 'creative',
                            'title'      => 'Creative Writing & Poetics',
                            'image'      => 'index/images/custom/track_creative.jpg',
                            'image_alt'  => 'Creative Writing and Poetics Craft',
                            'icon'       => 'fa-solid fa-feather-pointed',
                            'icon_class' => 'stream-icon-creative',
                            'pill_class' => 'stream-pill-creative',
                        ],
                        [
                            'key'        => 'academic',
                            'title'      => 'Academic & Research Writing',
                            'image'      => 'index/images/custom/track_academic.jpg',
                            'image_alt'  => 'Academic and Research Writing Desk',
                            'icon'       => 'fa-solid fa-book-bookmark',
                            'icon_class' => 'stream-icon-academic',
                            'pill_class' => 'stream-pill-academic',
                        ],
                        [
                            'key'        => 'professional',
                            'title'      => 'Professional & Digital Writing',
                            'image'      => 'index/images/custom/track_professional.jpg',
                            'image_alt'  => 'Professional and Digital Writing Desk',
                            'icon'       => 'fa-solid fa-pen-nib',
                            'icon_class' => 'stream-icon-professional',
                            'pill_class' => 'stream-pill-professional',
                        ],
                    ],
                ],
            ],
            [
                'section_key' => 'about_institute',
                'section_type'=> 'about',
                'name'        => 'About The Institute',
                'badge_text'  => 'About The Institute',
                'title'       => 'Bridging Creative Passion with Academic Rigour',
                'description' => 'The Institute of Creative and Research Writing (ICRW) is an independent academic and literary platform delivering focused, single-session live workshops and masterclasses on Zoom — connecting emerging writers and researchers directly with published authors, critics, and scholars for intensive craft training and personalized mentor critique.',
                'image'       => 'index/images/custom/about_study.jpg',
                'image_alt'   => 'ICRW Scholarly Study Desk',
                'sort_order'  => 3,
                'data'        => [
                    'features' => [
                        [
                            'title'      => 'Direct Mentor Critique',
                            'desc'       => 'Hands-on feedback on your writing',
                            'icon'       => 'fa-solid fa-comments',
                            'icon_class' => 'icon-critique',
                        ],
                        [
                            'title'      => 'Guest Speaker Series',
                            'desc'       => 'Published authors & scholars',
                            'icon'       => 'fa-solid fa-chalkboard-user',
                            'icon_class' => 'icon-guest',
                        ],
                    ],
                ],
            ],
            [
                'section_key' => 'workshop_spotlight',
                'section_type'=> 'workshop_spotlight',
                'name'        => 'Upcoming Single Workshop Spotlight',
                'badge_text'  => 'UPCOMING LIVE MASTERCLASS SPOTLIGHT',
                'title'       => 'Featured Single-Session Workshop on Zoom',
                'subtitle'    => 'ICRW delivers standalone, focused live masterclasses — no lengthy multi-week courses. Enroll directly for our next scheduled live session with intimate mentor critique.',
                'button_text' => 'Register for Workshop',
                'sort_order'  => 4,
                'data'        => [
                    'workshops' => [
                        'creative' => [
                            'tab_label'   => 'Creative Writing',
                            'badge'       => 'Stream 01 • Creative Writing & Fiction',
                            'badgeClass'  => 'stream-pill-creative',
                            'trackTag'    => 'Creative Writing Masterclass',
                            'title'       => 'Fiction Architecture & Scene Psychology',
                            'desc'        => 'An intensive 2-hour craft masterclass designed to elevate narrative pacing, scene-by-scene conflict dynamics, and subtextual tension. Bring your current opening pages for live line-by-line critique.',
                            'img'         => 'index/images/custom/track_creative.jpg',
                            'schedule'    => 'Saturday • 8:00 PM – 10:00 PM PKT',
                            'duration'    => '120-Min Live Intensive',
                            'seats'       => 'Only 7 of 25 Seats Left',
                            'seatPercent' => '72%',
                            'p1'          => 'Three-Act Structure & Dynamic Scene Pacing',
                            'p2'          => 'Direct Line-by-Line Manuscript Critique',
                            'p3'          => 'Downloadable Scene Matrix & Prompt Kit',
                            'p4'          => 'Verifiable ICRW Completion Certificate',
                            'waMsg'       => 'Hello ICRW, I would like to register for the single masterclass: Fiction Architecture & Scene Psychology',
                        ],
                        'academic' => [
                            'tab_label'   => 'Academic & Research',
                            'badge'       => 'Stream 02 • Academic & Research Writing',
                            'badgeClass'  => 'stream-pill-academic',
                            'trackTag'    => 'Academic Research Clinic',
                            'title'       => 'Systematic Literature Review & Synthesis Matrices',
                            'desc'        => 'Build PRISMA-compliant search flows, thematic coding spreadsheets, and synthesize hundreds of academic papers into coherent scholarly arguments with published mentor critique.',
                            'img'         => 'index/images/custom/track_academic.jpg',
                            'schedule'    => 'Sunday • 3:00 PM – 5:00 PM PKT',
                            'duration'    => '120-Min Live Intensive',
                            'seats'       => 'Only 9 of 25 Seats Left',
                            'seatPercent' => '64%',
                            'p1'          => 'PRISMA-Compliant Search Protocols',
                            'p2'          => 'Live Review of Draft Synthesis Tables',
                            'p3'          => 'Excel Synthesis & Thematic Templates',
                            'p4'          => 'Verifiable ICRW Completion Certificate',
                            'waMsg'       => 'Hello ICRW, I would like to register for the single masterclass: Systematic Literature Review & Synthesis Matrices',
                        ],
                        'professional' => [
                            'tab_label'   => 'Professional & Digital',
                            'badge'       => 'Stream 03 • Professional & Digital Writing',
                            'badgeClass'  => 'stream-pill-professional',
                            'trackTag'    => 'Professional Writing Intensive',
                            'title'       => 'Thought Leadership Op-Eds & Media Commentary',
                            'desc'        => 'Pitch leading national and international dailies (Dawn, Tribune, Al Jazeera) and write compelling analytical op-eds that influence opinion and establish professional authority.',
                            'img'         => 'index/images/custom/track_professional.jpg',
                            'schedule'    => 'Friday • 7:30 PM – 9:30 PM PKT',
                            'duration'    => '120-Min Live Intensive',
                            'seats'       => 'Only 6 of 20 Seats Left',
                            'seatPercent' => '70%',
                            'p1'          => 'Op-Ed Hook Craft & Media Pitching Strategy',
                            'p2'          => 'Live Headline & Lead Editorial Critique',
                            'p3'          => 'Editor Pitch Email Samples & Style Deck',
                            'p4'          => 'Verifiable ICRW Completion Certificate',
                            'waMsg'       => 'Hello ICRW, I would like to register for the single masterclass: Thought Leadership Op-Eds & Media Commentary',
                        ],
                    ],
                ],
            ],
            [
                'section_key' => 'faculty_leadership',
                'section_type'=> 'faculty_showcase',
                'name'        => 'Academic Leadership & Faculty',
                'badge_text'  => 'Academic Leadership',
                'title'       => 'Faculty & Experts on Board',
                'subtitle'    => 'Learn directly from internationally acclaimed authors, university professors, researchers, and inclusive pedagogy specialists.',
                'sort_order'  => 5,
                'data'        => [
                    'members' => [
                        [
                            'anchor'      => 'dr-syrrina',
                            'name'        => 'Dr. Syrrina Ahsan Ali Haque',
                            'role'        => 'CEO & Founder • Postdoc Fellow (USA)',
                            'affiliation' => 'Visiting Professor & Former Head DELL, Univ. of Lahore',
                            'image'       => 'index/assets/faculty_syrrina.jpg',
                            'image_alt'   => 'Dr. Syrrina Ahsan Ali Haque',
                            'quote'       => 'Where Ideas become Words. Dedicated to bridging scholarly rigour and literary creativity across global borders, guiding learners from initial concepts to internationally published research.',
                            'highlights'  => ['NeMLA Book Award Winner', 'SUNY Buffalo Fellow', 'Bloomsbury Author'],
                        ],
                        [
                            'anchor'      => 'ms-amber',
                            'name'        => 'Ms. Amber Arif',
                            'role'        => 'Head of ICT, STEM & Assistive Tech • Canada',
                            'affiliation' => 'Master’s in Computer Science • Assistive Technology Coach (Canada)',
                            'image'       => 'index/assets/faculty_amber.jpg',
                            'image_alt'   => 'Ms. Amber Arif',
                            'quote'       => 'Empowering every learner with adaptive technology and standardized exam mastery, guiding students to consistently secure top world and regional Cambridge distinctions.',
                            'highlights'  => ['World-Top Distinctions', 'UCLES & Pearson Examiner', 'Assistive Tech (Canada)'],
                        ],
                    ],
                ],
            ],
            [
                'section_key' => 'certification',
                'section_type'=> 'certification',
                'name'        => 'Official Credential Verification',
                'badge_text'  => 'Tamper-Proof Accreditations',
                'title'       => 'Official Credential Verification System',
                'description' => 'Every certificate of completion issued by the Institute of Creative and Research Writing bears an institutional registration code and digital seal. Academic institutions, publishers, and employers can verify participant completion records instantly.',
                'image'       => 'index/assets/certificate.jpg',
                'image_alt'   => 'Official ICRW Certificate of Completion Specimen',
                'button_text' => 'Verify',
                'sort_order'  => 6,
                'data'        => [
                    'input_label'   => 'Enter Certificate Verification ID:',
                    'placeholder'   => 'e.g. ICRW-2026-CW01',
                    'image_caption' => 'Official ICRW Certificate Specimen with Medallion Seal & Verification QR',
                    'sample_codes'  => ['ICRW-2026-CW01', 'ICRW-2026-AR04'],
                ],
            ],
            [
                'section_key' => 'portal_simulator',
                'section_type'=> 'portal_elibrary',
                'name'        => 'Student Portal & E-Library',
                'badge_text'  => 'Virtual Campus',
                'title'       => 'Integrated Student Portal & Manuscript Sandbox',
                'description' => 'Enrolled participants receive dedicated access to our secure student workspace. Submit weekly drafts, access recorded lectures from international masterclasses, and receive line-by-line editorial feedback directly from mentors.',
                'button_text' => 'Launch Interactive Portal Demo →',
                'sort_order'  => 7,
                'data'        => [
                    'portal_features' => [
                        ['title' => 'Recorded Lecture Archives', 'desc' => 'Never miss a live session; review HD class recordings anytime.', 'icon' => 'fa fa-folder-closed text-success'],
                        ['title' => 'Manuscript Critiques & Rubrics', 'desc' => 'Detailed rubric feedback on fiction and scholarly drafts.', 'icon' => 'fa fa-file-lines text-primary'],
                        ['title' => 'Verifiable Digital Credentials', 'desc' => 'Direct download of tamper-proof certificates upon evaluation.', 'icon' => 'fa fa-award text-warning'],
                    ],
                    'elibrary_badge'       => 'Open Scholarly Access',
                    'elibrary_title'       => 'ICRW Digital E-Library',
                    'elibrary_description' => 'Curated repository of academic style guides, citation cheat sheets (APA 7th, MLA 9th, Chicago), literary journals, and manuscript submission checklists.',
                    'elibrary_button'      => 'Download Complete Resource Bundle',
                    'elibrary_items'       => [
                        ['title' => 'APA 7th Edition Comprehensive Style Guide & Reference Sheet', 'type' => 'PDF Guide', 'size' => '2.4 MB'],
                        ['title' => 'Academic Journal Article Submission & Peer-Review Checklist', 'type' => 'Checklist', 'size' => '850 KB'],
                        ['title' => 'The Craft of Flash Fiction: Micro-Narrative Structure Handbook', 'type' => 'Monograph', 'size' => '1.8 MB'],
                        ['title' => 'Turnitin Similarity Reduction & Scholarly Paraphrasing Kit', 'type' => 'Toolkit', 'size' => '1.1 MB'],
                    ],
                ],
            ],
            [
                'section_key' => 'disclaimer_banner',
                'section_type'=> 'disclaimer',
                'name'        => 'Guest Speakers Disclaimer Banner',
                'title'       => 'Institutional Policy – Guest Speakers & Contributors',
                'description' => 'Views and expressions shared by guest speakers during live workshops are their own and do not necessarily reflect ICRW official policies.',
                'button_text' => 'Read Full Disclaimer',
                'sort_order'  => 8,
                'data'        => [],
            ],
        ];

        foreach ($sections as $sec) {
            CmsSection::firstOrCreate(
                ['page_id' => $page->id, 'section_key' => $sec['section_key']],
                array_merge($sec, ['page_id' => $page->id, 'is_active' => true])
            );
        }
    }

    private function seedFacultyPage(): void
    {
        $page = CmsPage::firstOrCreate(
            ['slug' => 'faculty'],
            [
                'title'            => 'Faculty & Leadership',
                'template'         => 'faculty',
                'is_active'        => true,
                'is_system'        => true,
                'meta_title'       => 'Faculty & Leadership | Institute of Creative and Research Writing (ICRW)',
                'meta_description' => 'Meet the leadership and distinguished faculty at ICRW: Dr. Syrrina Ahsan Ali Haque (CEO & Founder) and Ms. Amber Arif (Head of ICT & Assistive Learning).',
                'meta_keywords'    => 'ICRW faculty, Dr. Syrrina Ahsan Ali Haque, Ms. Amber Arif, academic leadership, creative writing mentors, Bloomsbury author',
                'robots'           => 'index, follow',
                'og_title'         => 'Faculty & Academic Leadership — ICRW',
                'og_description'   => 'Learn directly from internationally acclaimed authors, researchers, Cambridge examiners, and assistive technology specialists.',
                'og_image'         => 'index/assets/faculty_syrrina.jpg',
                'schema_type'      => 'ProfilePage',
            ]
        );

        $sections = [
            [
                'section_key' => 'faculty_hero',
                'section_type'=> 'faculty_hero',
                'name'        => 'Faculty Page Hero',
                'badge_text'  => 'Distinguished Academic Leadership',
                'title'       => 'Faculty & Experts on Board',
                'subtitle'    => '"The Institute brings together internationally acclaimed writers, poets, scholars, researchers, professors, educationists, and special needs experts."',
                'description' => 'Bringing World-Class Authors and Research Supervisors Directly Into Your Classroom',
                'sort_order'  => 1,
                'data'        => [],
            ],
            [
                'section_key' => 'faculty_profiles',
                'section_type'=> 'faculty_profiles',
                'name'        => 'Detailed Faculty Profiles',
                'title'       => 'Core Academic Leadership',
                'sort_order'  => 2,
                'data'        => [
                    'profiles' => [
                        [
                            'anchor'           => 'dr-syrrina',
                            'name'             => 'Dr. Syrrina Ahsan Ali Haque',
                            'role'             => 'CEO & Founder • Postdoc Fellow (USA)',
                            'image'            => 'index/assets/faculty_syrrina.jpg',
                            'image_alt'        => 'Dr. Syrrina Ahsan Ali Haque - CEO & Founder, ICRW',
                            'position_heading' => 'Visiting Professor & Former Head DELL (University of Lahore)',
                            'affiliations'     => 'Teaches English Literature, Creative & Academic Writing, and Research Methodology at: Kinnaird College for Women, University of Lahore, University at Buffalo (SUNY USA), Lahore School of Economics (LSE), LGSIDP - University of London, and Government College University (GCU).',
                            'bio'              => "Dr. Syrrina Ahsan Ali Haque completed her postdoctoral fellowship from the University at Buffalo, USA, and serves as a Member of the Board of Governors SPS. An internationally recognized scholar and author, her book manuscript Dialogue on Partition: Literature Knows No Borders won the prestigious Book Award at the NeMLA 51st Convention in Boston, USA.\n\nShe has delivered keynote talks at universities and on television, and conducted workshops on literary criticism, creative writing, and academic research methodology across the globe. Her scholarly research articles and chapters have been published in peer-reviewed journals and books by Routledge and Cambridge Scholars. Her research paper received the Best Paper Award in Japan, she won the Summer Fellowship Award, USA, and was placed on the Principal’s Roll of Honor list.",
                            'list_heading'     => 'Published Books & Literary Works:',
                            'publications'     => [
                                'Dialogue on Partition: Literature Knows No Borders (2021) — Publisher: Bloomsbury. Winner of the NeMLA Book Award, Boston, USA. Currently being taught in universities across the USA, India, and Pakistan.',
                                'Sand in the Castle: A Collection of Short Stories (2010) — Published in USA. Currently taught in literature courses in the USA and Pakistan.',
                                'Cultural Confessions in Khaled Hosseini’s Works (2017) — Academic non-fiction examining diaspora, trauma, and identity.',
                                'A Cartographic Journey of Race, Gender and Power: Global Identity — Edited volume on transcultural theory and postcolonial dynamics.',
                                'Upcoming Novel: Mynah: A Saga of Migrations (2027) — To be launched internationally in the UK, USA, Australia, India, and Pakistan.',
                            ],
                        ],
                        [
                            'anchor'           => 'ms-amber',
                            'name'             => 'Ms. Amber Arif',
                            'role'             => 'Head of ICT, STEM & Assistive Tech • Canada',
                            'image'            => 'index/assets/faculty_amber.jpg',
                            'image_alt'        => 'Ms. Amber Arif - Head of ICT, STEM & Assistive Learning Initiatives, ICRW',
                            'position_heading' => 'Former Head of Department & ICT Teacher (Lahore Grammar School - LGS)',
                            'affiliations'     => 'External Examiner & Moderator (Pearson Edexcel & Cambridge Assessment International Education - UCLES) • Assistive Technology Coach (Canada) • Master’s in Computer Science.',
                            'bio'              => "Amber Arif is an experienced ICT and STEM educator, curriculum developer, and instructional leader currently based in Canada, with a career spanning over two decades across Pakistan, the UK, and Canada. In Pakistan, she served as Head of Department and ICT Teacher at Lahore Grammar School, where she designed curricula and taught O-Level, A-Level Computer Studies, IGCSE ICT, and Applied ICT while consulting for educational institutions.\n\nHer students consistently achieved top academic distinctions, securing multiple world-highest and regional-top marks across Cambridge examinations. Her UK experience includes teaching across secondary and Special Educational Needs (SEN) environments, and serving as an External Examiner and Moderator for Pearson Edexcel and Cambridge Assessment International Education (UCLES) for O-Level, IGCSE, and A-Level examinations.\n\nIn Canada, she leads innovative STEM, coding, and LEGO Robotics initiatives, coaching robotics teams and managing regional coding programs. She serves as a specialized Assistive Technology Coach empowering K–12 students with special needs using adaptive learning tools, multimodal speech-to-text workflows, and cognitive structuring aids.",
                            'list_heading'     => 'International Qualifications & Specializations:',
                            'publications'     => [
                                'Cambridge Assessment (UCLES): Examiner and Moderator development courses in the UK, UAE, and online for O/A-Levels.',
                                'Pearson Edexcel: Certified External Examiner and curriculum consultant across primary, secondary, and tertiary stages.',
                                'CPD Certifications (UK): Safeguarding Children, Autism Spectrum Awareness, Safer Working Practices, and Safeguarding Children with Disabilities.',
                                'Digital Humanities Lead at ICRW: Computational narrative mining, distant reading, and technological literacy for literary scholars.',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'section_key'           => 'visiting_faculty',
                'section_type'          => 'visiting_faculty',
                'name'                  => 'Visiting Faculty & Collaboration Box',
                'badge_text'            => 'Global Collaboration',
                'title'                 => 'Distinguished Guest Authors & Visiting Scholars',
                'description'           => 'In addition to core leadership, ICRW collaborates with guest novelists, PEN awardees, British Council master trainers, Cambridge assessors, and journal peer-reviewers across South Asia, the UK, and North America.',
                'button_text'           => 'Browse Workshop Offerings',
                'button_link'           => '/#single-workshop',
                'secondary_button_text' => 'Apply as a Visiting Guest Speaker',
                'secondary_button_link' => 'mailto:icrwofficial@gmail.com',
                'sort_order'            => 3,
                'data'                  => [],
            ],
        ];

        foreach ($sections as $sec) {
            CmsSection::firstOrCreate(
                ['page_id' => $page->id, 'section_key' => $sec['section_key']],
                array_merge($sec, ['page_id' => $page->id, 'is_active' => true])
            );
        }
    }

    private function seedWorkshopDetailsPage(): void
    {
        $page = CmsPage::firstOrCreate(
            ['slug' => 'workshop-details'],
            [
                'title'            => 'Workshop Details',
                'template'         => 'workshop-details',
                'is_active'        => true,
                'is_system'        => true,
                'meta_title'       => 'Workshop Details & Syllabus | Institute of Creative and Research Writing (ICRW)',
                'meta_description' => 'Explore detailed masterclass syllabus, live Zoom schedules, mentor credentials, and registration details for ICRW single-session interactive workshops.',
                'meta_keywords'    => 'ICRW workshop syllabus, live writing masterclass, Zoom writing clinic, screenplaywriting, academic research workshop',
                'robots'           => 'index, follow',
                'og_title'         => 'Workshop Syllabus & Registration — ICRW',
                'og_description'   => 'Explore 4-module live interactive workshop syllabi, mentor critique sessions, and verifiable ICRW certificates.',
                'og_image'         => 'index/images/custom/track_creative.jpg',
                'schema_type'      => 'Course',
            ]
        );

        CmsSection::firstOrCreate(
            ['page_id' => $page->id, 'section_key' => 'workshop_header'],
            [
                'page_id'      => $page->id,
                'section_key'  => 'workshop_header',
                'section_type' => 'custom_content',
                'name'         => 'Workshop Page Default Copy',
                'badge_text'   => 'Certificate Included',
                'title'        => 'Masterclass Executive Overview',
                'subtitle'     => 'Comprehensive Curriculum & Modules',
                'description'  => 'Each module includes rigorous academic guidance, live breakdown of exemplar texts, and interactive writing prompts with direct mentor feedback.',
                'sort_order'   => 1,
                'is_active'    => true,
                'data'         => [],
            ]
        );
    }
}
