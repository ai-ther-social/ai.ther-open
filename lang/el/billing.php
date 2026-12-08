<?php

declare(strict_types=1);

return [
    'title' => 'Χρέωση',

    'past_due_notice' => [
        'title' => 'Ληξιπρόθεσμη πληρωμή',
        'description' => 'Ενημερώστε τη μέθοδο πληρωμής σας για να διατηρήσετε ενεργή τη συνδρομή σας.',
        'cta' => 'Ενημέρωση πληρωμής',
    ],

    'subscribe' => [
        'billed_monthly' => 'Μηνιαία χρέωση',
        'prices' => [
            'socials' => ['monthly' => '$19', 'yearly_per_month' => '$15.83', 'yearly' => '$190'],
            'workspaces' => ['monthly' => '$99', 'yearly_per_month' => '$82.50', 'yearly' => '$990'],
        ],
    ],

    'plans' => [
        'description' => 'Αναβαθμίστε ή υποβαθμίστε οποιαδήποτε στιγμή.',
        'monthly' => 'Μηνιαία',
        'yearly' => 'Ετήσια',
        'save_two_months' => '2 μήνες δωρεάν',
        'per_month' => '/μήνα',
        'per_year' => '/έτος',
        'workspaces_one' => 'Ένα workspace',
        'workspaces_unlimited' => 'Απεριόριστα workspaces',
        'workspaces_tooltip' => 'Ένα workspace είναι ένα brand ή ένας πελάτης, ξεχωριστά από τα υπόλοιπα: με δικούς του λογαριασμούς social, υπογραφές, ετικέτες, analytics, δικαιώματα μελών και σύνδεση MCP.',
        'current' => 'Τρέχον πλάνο',
        'switch_to_yearly' => 'Μετάβαση σε ετήσιο',
        'switch_to_monthly' => 'Μετάβαση σε μηνιαίο',
        'select' => 'Επιλέξτε :plan',
        'upgrade' => 'Αναβάθμιση σε :plan',
        'downgrade' => 'Υποβάθμιση σε :plan',
        'billed_yearly_total' => 'Ετήσια χρέωση · :price (2 μήνες δωρεάν)',
        'socials_tagline' => 'Ιδανικό για creators και μικρά brands.',
        'workspaces_tagline' => 'Ιδανικό για agencies και μεγαλύτερες επιχειρήσεις.',
        'everything_included' => 'Όλα περιλαμβάνονται',
        'features' => [
            'networks_all' => 'Όλα τα κοινωνικά δίκτυα περιλαμβάνονται',
            'networks_all_tooltip' => 'Δημοσιεύστε σε όλα από ένα σημείο.',
            'accounts_unlimited' => 'Απεριόριστοι λογαριασμοί',
            'accounts_unlimited_tooltip' => 'Συνδέστε όσους λογαριασμούς θέλετε, ακόμη και πολλούς από το ίδιο δίκτυο. Τρία Instagram, για παράδειγμα.',
            'calendar' => 'Ημερολόγιο περιεχομένου',
            'ideas' => 'Σχεδιασμός περιεχομένου',
            'ideas_tooltip' => 'Σημειώστε τις ιδέες σας, οργανώστε τες σε ένα σημείο και κάντε τις καλύτερες περιεχόμενο όποτε θέλετε.',
            'calendar_tooltip' => 'Δείτε όλα τα προγραμματισμένα και δημοσιευμένα posts σε ένα σημείο, ανά μήνα ή εβδομάδα.',
            'ai' => 'Βοηθός γραφής AI',
            'ai_tooltip' => 'Γράψτε, ξαναγράψτε και προσαρμόστε τον τόνο των posts σας με AI, στη γλώσσα σας.',
            'mcp' => 'Χρησιμοποιήστε το ai.ther από Claude ή ChatGPT',
            'mcp_tooltip' => 'Συνδέστε το Claude, το ChatGPT ή άλλη AI. Ζητήστε της να δημιουργεί και να προγραμματίζει posts, να γεμίζει την ουρά, να οργανώνει ιδέες και να δείχνει την ανάπτυξή σας.',
            'repurpose' => 'Αυτόματη αναδημοσίευση βίντεο',
            'repurpose_tooltip' => 'Ανεβάσατε ένα βίντεο στο Instagram; Το ai.ther το αναδημοσιεύει αυτόματα σε TikTok, YouTube, Facebook και στα άλλα δίκτυά σας.',
            'analytics' => 'Προηγμένα στατιστικά',
            'analytics_tooltip' => 'Δείτε όλα τα δίκτυά σας μαζί, όπως τους συνολικούς ακόλουθους, ή φιλτράρετε ανά δίκτυο και ανά post. Προβολές, απήχηση, likes, σχόλια και άλλα, για να ξέρετε τι αποδίδει.',
            'team' => 'Απεριόριστα μέλη ομάδας',
            'team_tooltip' => 'Προσκαλέστε όσα άτομα θέλετε στην ομάδα σας, χωρίς επιπλέον κόστος. Ορίστε τι μπορεί να κάνει ο καθένας και εγκρίνετε τα posts πριν δημοσιευτούν.',
        ],
    ],

    'current_plan' => [
        'statuses' => [
            'active' => 'Ενεργό',
            'trial' => 'Δωρεάν δοκιμή',
            'cancelling' => 'Ακυρώθηκε',
            'past_due' => 'Ληξιπρόθεσμο',
        ],
        'change' => 'Αλλαγή πλάνου',
        'subscribe' => 'Εγγραφή τώρα',
        'trial_until' => 'Δοκιμαστική περίοδος έως :date',
        'cancelled' => 'Ακυρώθηκε, λήγει στις :date',
        'discount_until' => 'Έκπτωση :discount έως :date',
        'discount_forever' => 'Έκπτωση :discount σε κάθε πληρωμή',
        'discount_once' => 'Έκπτωση :discount στην επόμενη πληρωμή',
    ],

    'subscription' => [
        'title' => 'Μέθοδοι πληρωμής',
        'default' => 'Προεπιλογή',
        'description' => 'Ενημερώστε την κάρτα ή τα στοιχεία χρέωσης στο Stripe.',
        'no_payment_method' => 'Δεν υπάρχει καταχωρημένη μέθοδος πληρωμής ακόμη.',
        'expires_on' => 'Λήγει :date',
        'manage_stripe' => 'Διαχείριση στο Stripe',
    ],

    'tabs' => [
        'plan' => 'Πλάνο',
        'invoices' => 'Τιμολόγια',
    ],

    'invoices' => [
        'columns' => [
            'date' => 'Ημερομηνία',
            'amount' => 'Ποσό',
            'status' => 'Κατάσταση',
        ],
        'empty_title' => 'Δεν υπάρχουν ακόμη τιμολόγια',
        'empty_description' => 'Τα τιμολόγιά σας θα εμφανίζονται εδώ μετά την πρώτη σας πληρωμή.',
        'paid' => 'Πληρωμένο',
        'download' => 'Λήψη τιμολογίου',
    ],

    'flash' => [
        'plan_changed' => 'Είστε πλέον στο πρόγραμμα :plan.',
        'cannot_manage' => 'Μόνο ο κάτοχος του λογαριασμού μπορεί να διαχειρίζεται τη χρέωση.',
        'too_many_workspaces' => 'Έχετε :count workspaces. Αυτό το πλάνο περιλαμβάνει :limit — διαγράψτε τα επιπλέον πριν αλλάξετε.',
        'subscription_required' => 'Απαιτείται ενεργή συνδρομή για τη χρήση των λειτουργιών AI.',
    ],

    'processing' => [
        'page_title' => 'Επεξεργασία...',
        'title' => 'Επεξεργασία της συνδρομής σας',
        'description' => 'Παρακαλούμε περιμένετε όσο ρυθμίζουμε τον λογαριασμό σας. Θα πάρει μόνο μια στιγμή.',
    ],
    'refunds' => [
        'request_cta' => 'Request refund',
        'submitted_flash' => 'Refund request :protocol received. Check your email for confirmation.',
        'no_eligible_trial' => 'Your subscription is currently in a free trial, so no charge has been billed yet.',
        'no_eligible_zero_invoice' => 'Your latest invoice had no amount charged (covered by a 100% discount or trial), so there is no paid charge available to refund yet.',
        'no_eligible_default' => 'There are no paid charges currently available for a new refund request.',
        'mail' => [
            'confirmation_subject' => 'Refund request received (:protocol)',
            'confirmation_title' => 'We received your refund request',
            'confirmation_preview' => 'Your refund request :protocol has been recorded for review.',
            'confirmation_body' => 'Our billing team has recorded your refund request. Keep the protocol below for reference while we review your charge.',
            'confirmation_footer' => 'You will receive another email as soon as your request is updated. Refunding an invoice does not automatically cancel an active recurring subscription unless requested.',
            'updated_subject' => 'Refund request :protocol: :status',
            'updated_title' => 'Refund request :status',
            'updated_preview' => 'Your refund request :protocol status is now :status.',
            'updated_body' => 'Your refund request :protocol has been updated to :status.',
            'updated_footer' => 'If a refund was issued to your original card or Pix account, bank settlement timing depends on your financial institution.',
            'protocol_label' => 'Protocol',
            'status_label' => 'Status',
            'amount_label' => 'Amount',
            'refund_reference_label' => 'Stripe refund ID',
            'notes_label' => 'Review notes',
        ],
    ],
];
