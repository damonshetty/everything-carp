<?php
/**
 * 1.6.38 QUIZ: questions. Every answer is from the linked official / reputable page (checked 25 Oct 2026; saved copies in
 * /workspace/quiz-1638/sources/). Venue questions use only facts already on our own venue pages.
 * Each question: id, q (question), a (right answer), w (3 wrong answers), e (one-line explanation), s (source URL), sl (source name).
 * Options are shuffled in the browser; the right answer is matched by its text, never by its position.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_quiz_sources() {
	return array(
		'lic'   => array( 'https://www.gov.uk/fishing-licences/when-you-need-a-licence', 'GOV.UK: When you need a licence' ),
		'rods'  => array( 'https://www.gov.uk/fishing-licences/types-of-licences-and-rod-limits', 'GOV.UK: Types of licence and rod limits' ),
		'buy'   => array( 'https://www.gov.uk/fishing-licences/buy-a-fishing-licence', 'GOV.UK: Buy a fishing licence' ),
		'scot'  => array( 'https://www.gov.uk/fishing-licences/fishing-in-scotland-and-northern-ireland', 'GOV.UK: Fishing in Scotland and Northern Ireland' ),
		'rules' => array( 'https://www.gov.uk/freshwater-rod-fishing-rules', 'GOV.UK: Freshwater rod fishing rules' ),
		'close' => array( 'https://www.gov.uk/freshwater-rod-fishing-rules/when-and-where-you-can-fish', 'GOV.UK: When and where you can fish' ),
		'size'  => array( 'https://www.gov.uk/freshwater-rod-fishing-rules/fish-size-and-catch-limits', 'GOV.UK: Fish size and catch limits' ),
		'tack'  => array( 'https://www.gov.uk/freshwater-rod-fishing-rules/tackle-you-can-use', 'GOV.UK: Tackle you can use' ),
		'crt'   => array( 'https://canalrivertrust.org.uk/things-to-do/fishing/caring-for-our-fish/freshwater-fish-species/carp', 'Canal & River Trust: Carp' ),
		'crtb'  => array( 'https://canalrivertrust.org.uk/things-to-do/fishing/learn-to-fish/beginners-guide-canal-fishing', 'Canal & River Trust: Beginner’s guide to canal fishing' ),
		'brfc'  => array( 'https://anglingtrust.net/2026/06/11/british-carp-record/', 'Angling Trust: New British Carp Record (BRFC, 11 June 2026)' ),
		'ats'   => array( 'https://anglingtrust.net/wp-content/uploads/2024/06/Health-Safety-Guidance-Freshwater-240610.pdf', 'Angling Trust: Health & Safety Guidance for Freshwater Anglers' ),
		'at'    => array( 'https://anglingtrust.net/get-involved/best-practice-freshwater/', 'Angling Trust: Best Practice Guide for Freshwater Angling' ),
		'ea'    => array( 'https://environmentagency.blog.gov.uk/2022/05/30/managing-the-risk-from-non-native-fish/', 'Environment Agency: Managing the risk from non-native fish' ),
	);
}

/** Quizzes. 'bonus' => true packs are only ever sent to signed-in visitors (server side). */
function ukfd_quizzes() {
	static $q = null;
	if ( null !== $q ) { return $q; }
	$v = function ( $slug ) { return array( home_url( '/places/' . $slug . '/' ), 'Everything Carp venue page (from the venue’s own website)' ); };
	$q = array(
		'easy' => array( 'title' => 'Easy carp fishing quiz', 'short' => 'Easy', 'blurb' => 'Licences, carp types and fish care basics. A gentle start.', 'qs' => array(
			array( 'id' => 'e1', 'q' => 'From what age do you need a rod fishing licence in England and Wales?', 'a' => '13', 'w' => array( '10', '16', '18' ), 'e' => 'Children under 13 do not need a licence; everyone 13 or older does.', 'src' => 'lic' ),
			array( 'id' => 'e2', 'q' => 'How much is a 12-month junior rod licence (ages 13 to 16)?', 'a' => 'It’s free', 'w' => array( '£7.30', '£14.70', '£24.50' ), 'e' => 'Junior licences for 13 to 16 year olds are free, but you still need one (under-13s need none). GOV.UK sets no supervision age; each fishery sets its own age rules, so anyone under 18 should fish with a responsible adult they know and check the venue’s rules first.', 'src' => 'buy' ),
			array( 'id' => 'e3', 'q' => 'Which carp is fully covered in scales?', 'a' => 'Common carp', 'w' => array( 'Mirror carp', 'Leather carp', 'Grass carp' ), 'e' => 'Common carp are fully scaled; mirrors are partly scaled and leathers have almost no scales.', 'src' => 'crt' ),
			array( 'id' => 'e12', 'q' => 'What must you do with any eel you catch (other than conger eels)?', 'a' => 'Release it alive', 'w' => array( 'Keep it if over 30cm', 'Use it as bait', 'Take it home' ), 'e' => 'GOV.UK: you must release any eels (except conger eels) you catch alive.', 'src' => 'size' ),
			array( 'id' => 'e5', 'q' => 'What should you do to an unhooking mat before you put a carp on it?', 'a' => 'Wet it', 'w' => array( 'Dry it with a towel', 'Put it in the sun', 'Nothing, just use it' ), 'e' => 'Always make sure the mat or cradle is wet before any fish goes on it.', 'src' => 'at' ),
			array( 'id' => 'e6', 'q' => 'Why should you wet your hands before handling a fish?', 'a' => 'To avoid removing its protective slime', 'w' => array( 'To get a better grip for photos', 'To wash off bait smells', 'It’s just tradition' ), 'e' => 'Wet hands avoid removing the slime that protects fish against infection.', 'src' => 'at' ),
			array( 'id' => 'e7', 'q' => 'Which of these is a classic floating bait for catching carp off the surface?', 'a' => 'Dog biscuits', 'w' => array( 'Lead shot', 'Crayfish', 'Sand eel' ), 'e' => 'Carp are mostly bottom feeders but can be caught off the top on bread or dog biscuits.', 'src' => 'crt' ),
			array( 'id' => 'e8', 'q' => 'How many barbels (whiskers) does a carp have on its upper lip?', 'a' => 'Four: two long and two short', 'w' => array( 'None', 'Two', 'Six' ), 'e' => 'A carp’s upper lip has two long and two short barbels.', 'src' => 'crt' ),
			array( 'id' => 'e9', 'q' => 'Do you need an England and Wales rod licence to fish most of Scotland?', 'a' => 'No, only in the Border Esk region', 'w' => array( 'Yes, everywhere in Scotland', 'Only on lochs', 'Only if you are over 16' ), 'e' => 'Most of Scotland needs only the landowner’s or club’s permission; the Border Esk region needs the England and Wales licence.', 'src' => 'scot' ),
			array( 'id' => 'e10', 'q' => 'Seven Lakes Fishery, listed on Everything Carp, is in which county?', 'a' => 'Berkshire', 'w' => array( 'Kent', 'Essex', 'Cornwall' ), 'e' => 'Seven Lakes Fishery is at Aldermaston in Berkshire.', 'srcv' => 'seven-lakes-fishery', 'venue' => 1 ),
			array( 'id' => 'e11', 'q' => 'How should you carry a carbon rod or pole near power lines?', 'a' => 'Horizontally, parallel with the ground', 'w' => array( 'Upright, so it is easy to see', 'Over your shoulder, tip up', 'Any way, carbon is safe' ), 'e' => 'Carbon rods and poles conduct electricity and power lines can arc over long distances, so carry them flat and never fish near power lines.', 'src' => 'ats' ),
		) ),
		'medium' => array( 'title' => 'Medium carp fishing quiz', 'short' => 'Medium', 'blurb' => 'Close seasons, rod limits, rigs and a bit of carp history.', 'qs' => array(
			array( 'id' => 'm1', 'q' => 'When is the coarse fish close season on rivers in England and Wales?', 'a' => '15 March to 15 June', 'w' => array( '1 January to 31 March', '1 June to 31 August', '15 June to 15 September' ), 'e' => 'You cannot fish for coarse fish on any river from 15 March to 15 June; most stillwaters and canals are open all year.', 'src' => 'close' ),
			array( 'id' => 'm2', 'q' => 'With a standard trout and coarse licence, how many rods can you use for carp?', 'a' => 'Up to 2', 'w' => array( '1', 'Up to 4', 'As many as you like' ), 'e' => 'The standard licence covers up to 2 rods for freshwater fish such as carp.', 'src' => 'rods' ),
			array( 'id' => 'm11', 'q' => 'What extra do you need to fish locks and weirs on the River Thames?', 'a' => 'An additional permit', 'w' => array( 'Nothing extra', 'A sea fishing licence', 'A boat licence' ), 'e' => 'GOV.UK: you need an additional permit to fish in locks and weirs on the River Thames.', 'src' => 'close' ),
			array( 'id' => 'm4', 'q' => 'Do spod and marker rods count towards your licence rod limit?', 'a' => 'No, unless they have hooks attached', 'w' => array( 'Yes, always', 'Only at night', 'Only on rivers' ), 'e' => 'Spod and marker rods are not affected by licence limits unless they have hooks attached.', 'src' => 'rods' ),
			array( 'id' => 'm5', 'q' => 'What is the maximum fine for fishing without a valid rod licence?', 'a' => 'Up to £2,500', 'w' => array( 'Up to £50', 'Up to £250', 'Up to £500' ), 'e' => 'You can be fined up to £2,500 if you cannot show a valid licence when asked.', 'src' => 'lic' ),
			array( 'id' => 'm6', 'q' => 'When were common carp brought to the UK?', 'a' => 'In the 13th or 14th century, as food', 'w' => array( 'By the Romans', 'In Victorian times, for sport', 'In the 1950s, for carp lakes' ), 'e' => 'Carp are not native; they arrived in medieval times as a food fish.', 'src' => 'crt' ),
			array( 'id' => 'm7', 'q' => 'For fish safety, how should your hook length compare with your reel line?', 'a' => 'Lower breaking strain than the reel line', 'w' => array( 'Higher breaking strain than the reel line', 'Exactly the same line', 'It doesn’t matter' ), 'e' => 'A weaker hook length means the least line is left behind if you snag, so a fish is not tethered.', 'src' => 'at' ),
			array( 'id' => 'm8', 'q' => 'Lead weights are only legal if they weigh 0.06g or less, or more than…', 'a' => '28.35g (1 ounce)', 'w' => array( '5g', '10g', '100g' ), 'e' => 'Lead between those sizes is banned because lead is toxic to birds.', 'src' => 'tack' ),
			array( 'id' => 'm9', 'q' => 'Is it legal to leave a baited rod in the water while you go off for a walk?', 'a' => 'No, rods must never be left unattended', 'w' => array( 'Yes, if the bite alarm is on', 'Yes, for up to 30 minutes', 'Only on private lakes' ), 'e' => 'It is illegal to leave a rod and line in the water unattended or out of your control.', 'src' => 'tack' ),
			array( 'id' => 'm10', 'q' => 'Linear Fisheries, listed on Everything Carp, is near which town?', 'a' => 'Witney, Oxfordshire', 'w' => array( 'Marden, Kent', 'Aldermaston, Berkshire', 'Newquay, Cornwall' ), 'e' => 'Linear Fisheries is a group of lakes near Witney in Oxfordshire.', 'srcv' => 'linear-fisheries', 'venue' => 1 ),
		) ),
		'hard' => array( 'title' => 'Hard carp fishing quiz', 'short' => 'Hard', 'blurb' => 'Byelaw details, Latin names and records. For seasoned anglers.', 'qs' => array(
			array( 'id' => 'h1', 'q' => 'What is the scientific name of the common carp?', 'a' => 'Cyprinus carpio', 'w' => array( 'Carassius carassius', 'Ctenopharyngodon idella', 'Tinca tinca' ), 'e' => 'Cyprinus carpio, of the family Cyprinidae.', 'src' => 'crt' ),
			array( 'id' => 'h2', 'q' => 'Which fish has the Latin name Tinca tinca?', 'a' => 'Tench', 'w' => array( 'Bream', 'Roach', 'Perch' ), 'e' => 'Tench: olive green with small red eyes, and “the best Latin name”.', 'src' => 'crtb' ),
			array( 'id' => 'h3', 'q' => 'Fishing several rods, how far apart may the butts of the outermost rods be at most?', 'a' => '3 metres', 'w' => array( '1 metre', '5 metres', '10 metres' ), 'e' => 'The distance between the outermost rod butts must not be more than 3 metres.', 'src' => 'tack' ),
			array( 'id' => 'h4', 'q' => 'How must you measure a fish for size limits?', 'a' => 'Tip of the snout to the fork of the tail', 'w' => array( 'Tip of the snout to the end of the tail', 'Gill plate to the tail', 'Around the widest part' ), 'e' => 'Byelaws say measure from the tip of the snout to the fork of the tail.', 'src' => 'size' ),
			array( 'id' => 'h5', 'q' => 'How many small coarse fish (up to 20cm, such as carp) may you take from rivers each day?', 'a' => '15', 'w' => array( '5', '10', '20' ), 'e' => 'The daily limit from rivers is 15 small fish up to 20cm; all other fish go back.', 'src' => 'size' ),
			array( 'id' => 'h6', 'q' => 'Which of these must you NOT use as bait in England and Wales?', 'a' => 'Crayfish', 'w' => array( 'Sweetcorn', 'Boilies', 'Bread' ), 'e' => 'Using crayfish as bait is banned.', 'src' => 'tack' ),
			array( 'id' => 'h7', 'q' => 'Keepnet mesh holes must be smaller than…', 'a' => '25mm', 'w' => array( '10mm', '50mm', '75mm' ), 'e' => 'Keepnets need knotless, non-metal mesh with holes under 25mm and must be over 2 metres long.', 'src' => 'tack' ),
			array( 'id' => 'h11', 'q' => 'When may you use a fish you have taken as bait?', 'a' => 'Only on the same waters where you caught it', 'w' => array( 'Anywhere in England and Wales', 'Only on rivers', 'Never, all fish baits are banned' ), 'e' => 'GOV.UK: you can only use fish as bait on the same waters where you caught them.', 'src' => 'tack' ),
			array( 'id' => 'h9', 'q' => 'What makes the non-native Prussian carp so hard to stop spreading?', 'a' => 'It can breed using other species’ sperm, making clones', 'w' => array( 'It can live out of water for days', 'It eats other carp’s eggs only', 'It only breeds in rivers' ), 'e' => 'Gynogenetic reproduction lets it produce clones, helping it set up new populations.', 'src' => 'ea' ),
			array( 'id' => 'h10', 'q' => 'What is the British record carp ratified by the BRFC in June 2026?', 'a' => '68lb 8oz', 'w' => array( '51lb 8oz', '59lb 12oz', '75lb 2oz' ), 'e' => 'The British Record (rod-caught) Fish Committee ratified Mike Nixon’s 68lb 8oz carp, caught on 1 May 2026 at Waterside Fishery, Chesham.', 'src' => 'brfc' ),

		) ),
		'bonus' => array( 'title' => 'Members’ bonus carp quiz', 'short' => 'Bonus', 'bonus' => true, 'blurb' => 'Ten extra questions for signed-in members.', 'qs' => array(
			array( 'id' => 'b1', 'q' => 'Where is the carp’s natural home range?', 'a' => 'Black, Caspian and Aral Sea basins', 'w' => array( 'The River Thames', 'North America’s Great Lakes', 'Australia’s Murray River' ), 'e' => 'Carp come from eastern Europe and Asia, around the Black, Caspian and Aral Sea basins.', 'src' => 'crt' ),
			array( 'id' => 'b2', 'q' => 'Which of these is listed as a natural predator of carp?', 'a' => 'Otter', 'w' => array( 'Kingfisher', 'Heron chick', 'Frog' ), 'e' => 'The Trust lists otters, cormorants, mink and pike.', 'src' => 'crt' ),
			array( 'id' => 'b3', 'q' => 'The first known angling book called the carp “a dainty fish”. Who probably wrote it?', 'a' => 'Dame Juliana Berners', 'w' => array( 'Izaak Walton', 'Richard Walker', 'Charles Darwin' ), 'e' => 'The book, probably by Dame Juliana Berners, said there were only a few carp in England.', 'src' => 'crt' ),
			array( 'id' => 'b4', 'q' => 'What must you do with a fish that is foul hooked (hooked outside the mouth)?', 'a' => 'Return it alive', 'w' => array( 'Keep it if it’s big enough', 'Weigh it first, then decide', 'Move it to another lake' ), 'e' => 'You must not keep foul-hooked fish; they must be returned alive.', 'src' => 'tack' ),
			array( 'id' => 'b5', 'q' => 'Which of these landing tools is banned in England and Wales?', 'a' => 'A gaff', 'w' => array( 'A knotless landing net', 'An unhooking mat', 'A weigh sling' ), 'e' => 'Gaffs (a pole with a big hook) and tailers must not be used.', 'src' => 'tack' ),
			array( 'id' => 'b6', 'q' => 'Before leaving your swim, what does best practice say to do?', 'a' => 'Reel in, remove baits and secure the hooks', 'w' => array( 'Leave the rods in the rests', 'Just turn the alarms up', 'Cast further out' ), 'e' => 'Never leave baited rods on the bank: birds can get tangled or take the bait.', 'src' => 'at' ),
			array( 'id' => 'b7', 'q' => 'Where should old or damaged fishing line go?', 'a' => 'The Anglers National Line Recycling Scheme', 'w' => array( 'In the lake margins', 'In the bankside bin, cut up', 'Burnt on a barbecue' ), 'e' => 'The Angling Trust asks anglers to recycle line through the national scheme.', 'src' => 'at' ),
			array( 'id' => 'b8', 'q' => 'How far ahead can you buy a rod licence?', 'a' => 'Up to 30 days before it starts', 'w' => array( 'Up to 7 days', 'Up to 6 months', 'Only on the day' ), 'e' => 'You can buy a licence up to 30 days before you want it to start.', 'src' => 'buy' ),
			array( 'id' => 'b9', 'q' => 'Why should anglers follow fishery rules on nets and equipment?', 'a' => 'To stop spreading disease and invasive species', 'w' => array( 'To keep nets looking new', 'Because nets are rented', 'So fish can’t see them' ), 'e' => 'Anglers can spread disease, parasites and invasive species between waters, so follow biosecurity rules.', 'src' => 'at' ),
			array( 'id' => 'b10', 'q' => 'Monk Lakes, listed on Everything Carp, is in which county?', 'a' => 'Kent', 'w' => array( 'Berkshire', 'Lincolnshire', 'Oxfordshire' ), 'e' => 'Monk Lakes is at Marden in Kent.', 'srcv' => 'monk-lakes', 'venue' => 1 ),
		) ),
	);
	$src = ukfd_quiz_sources();
	foreach ( $q as $slug => &$z ) {
		foreach ( $z['qs'] as &$x ) {
			if ( ! empty( $x['srcv'] ) ) { list( $x['s'], $x['sl'] ) = $v( $x['srcv'] ); } else { list( $x['s'], $x['sl'] ) = $src[ $x['src'] ]; }
		}
	}
	unset( $z, $x );
	return $q;
}
