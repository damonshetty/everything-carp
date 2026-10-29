<?php
/**
 * 1.6.50 LEARN data. Every fact in a built lesson carries a source (official/primary page, checked date).
 * 'tip' = angler tip: opinion, shown with "Awaiting Damon's check" until Damon signs it off.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_learn_src() {
	$d = '27 Oct 2026'; $e = '29 Oct 2026';
	return array(
		'at'    => array( 'Angling Trust: Best Practice Guide for Freshwater Angling (v8)', 'https://anglingtrust.net/wp-content/uploads/2025/09/Best-Practice-Guide-to-Freshwater-Angling-v8-compress.pdf', $d ),
		'govl'  => array( 'GOV.UK: Buy a rod fishing licence – when you need a licence', 'https://www.gov.uk/fishing-licences', $d ),
		'govw'  => array( 'GOV.UK: Freshwater rod fishing rules – when and where you can fish', 'https://www.gov.uk/freshwater-rod-fishing-rules/when-and-where-you-can-fish', $d ),
		'nrwl'  => array( 'Natural Resources Wales: Buy a fishing rod licence', 'https://naturalresources.wales/permits-and-permissions/buy-a-fishing-rod-licence/?lang=en', $d ),
		'nrws'  => array( 'Natural Resources Wales: coarse fish and eels open seasons', 'https://naturalresources.wales/guidance-and-advice/business-sectors/fisheries/angling-byelaws/when-what-and-where-you-can-fish/non-migratory-trout-arctic-charr-coarse-fish-and-eels-open-seasons/?lang=en', $d ),
		'nie'   => array( 'nidirect (DAERA): Angling rod licences explained', 'https://www.nidirect.gov.uk/articles/angling-rod-licences-explained', $d ),
		'nic'   => array( 'nidirect (DAERA): Coarse rod licence prices', 'https://www.nidirect.gov.uk/articles/coarse-rod-licence-prices-daera', $d ),
		'govt'  => array( 'GOV.UK: Freshwater rod fishing rules – tackle you can use', 'https://www.gov.uk/freshwater-rod-fishing-rules/tackle-you-can-use', $e ),
		'govs'  => array( 'GOV.UK: Freshwater rod fishing rules – fish size and catch limits', 'https://www.gov.uk/freshwater-rod-fishing-rules/fish-size-and-catch-limits', $e ),
		'govty' => array( 'GOV.UK: Buy a rod fishing licence – types of licences and rod limits', 'https://www.gov.uk/fishing-licences/types-of-licences-and-rod-limits', $e ),
		'govmv' => array( 'GOV.UK (Environment Agency): Apply to move live fish to or from a fishery', 'https://www.gov.uk/guidance/permission-to-move-live-fish-to-or-from-a-fishery', $e ),
		'ccd'   => array( 'GB Non-native Species Secretariat: Check Clean Dry', 'https://www.nonnativespecies.org/what-can-i-do/check-clean-dry/', $e ),
		'ena'   => array( 'Energy Networks Association: Angling Guidance (overhead power lines)', 'https://www.energynetworks.org/assets/images/Resource%20library/Angling%20Guidance%20Information%20Sheet%20Final.pdf', $e ),
		'metp'  => array( 'Met Office: High and low pressure', 'https://weather.metoffice.gov.uk/learn-about/weather/how-weather-works/high-and-low-pressure', $e ),
		'metw'  => array( 'Met Office: Wind flow', 'https://weather.metoffice.gov.uk/learn-about/weather/how-weather-works/high-and-low-pressure/wind-flow', $e ),
		'mets'  => array( 'Met Office: Winter water safety (cold water shock, Float to Live, ice)', 'https://weather.metoffice.gov.uk/warnings-and-advice/seasonal-advice/travel/out-and-about/winter-water-safety', $e ),
	);
}

/** Levels → lessons. 'secs' = section headings for outline pages. 'built' lessons have 'steps' and 'quiz'. */
function ukfd_learn_levels() {
	static $L = null;
	if ( $L ) { return $L; }
	$L = array(
		'beginner' => array( 'title' => 'Beginner', 'badge' => 'Bank Ready', 'icon' => '🎣', 'seo' => 'Beginner Carp Fishing Lessons',
			'intro' => 'Eight short lessons that take you from your first trip to the lake to landing, handling and returning a carp safely and legally.',
			'lessons' => array(
				'tackle-basics'          => array( 'Tackle basics', 'What a carp angler carries, and what each piece of kit is for.', array( 'Rods and reels', 'Line, hooks and leads', 'Nets, mats and unhooking kit', 'Pack your bag' ) ),
				'your-first-carp-rig'    => array( 'Your first carp rig', 'Build a simple hair rig step by step.', array( 'What a rig does', 'The hair rig, step by step', 'Lead set-ups that release safely', 'Check your rig' ) ),
				'carp-baits'             => array( 'Carp baits', 'Boilies, pellets, sweetcorn and particles, and when to use them.', array( 'Common carp baits', 'Preparing particles safely', 'Venue bait rules' ) ),
				'finding-carp'           => array( 'Finding carp', 'Watercraft: spotting where the fish are before you cast.', array( 'Reading the lake', 'Signs of feeding fish', 'Wind and features' ) ),
				'playing-and-landing'    => array( 'Playing and landing a carp', 'Keeping control from the bite to the net.', array( 'Setting the clutch', 'Playing the fish', 'Netting the fish' ) ),
				'handling-carp-safely'   => array( 'Handling carp safely', 'Keep it wet, keep it low and keep it quick: unhooking and returning a carp.', array(), 'built' => true ),
				'rod-licences-and-rules' => array( 'Rod licences and rules', 'When you need a rod licence, close seasons, and permission to fish.', array(), 'built' => true ),
				'etiquette-and-safety'   => array( 'Etiquette and safety', 'Being a good neighbour on the bank and staying safe.', array( 'Swim spacing and noise', 'Litter and line', 'Safety near water and power lines' ) ),
			) ),
		'moderate' => array( 'title' => 'Moderate', 'badge' => 'Swim Reader', 'icon' => '🧭', 'seo' => 'Moderate Carp Fishing Lessons',
			'intro' => 'Six lessons for anglers who have caught a few carp and want to find and feed fish more reliably.',
			'lessons' => array(
				'more-carp-rigs'      => array( 'More carp rigs', 'Chod, helicopter and other set-ups, and keeping them fish-safe.', array( 'Choosing a rig for the lakebed', 'Chod and helicopter set-ups', 'Fish-safe lead systems' ) ),
				'pva-bags-and-sticks' => array( 'PVA bags and sticks', 'Putting a small pile of bait right by your hook.', array( 'What PVA is', 'Tying a bag', 'Sticks and mesh' ) ),
				'spodding-and-baiting'=> array( 'Spodding and baiting up', 'Getting bait out accurately without overfeeding.', array( 'Spods and spombs', 'How much bait', 'Venue baiting rules' ) ),
				'marker-float-work'   => array( 'Marker float work', 'Finding depth and lakebed features.', array( 'Setting up a marker rod', 'Feeling the lead', 'Clipping up' ) ),
				'reading-the-weather' => array( 'Reading the weather', 'Wind, pressure and temperature on the bank.', array( 'Wind direction', 'Air pressure', 'Water temperature' ) ),
				'night-fishing-safety'=> array( 'Night fishing safety and rules', 'Staying safe and within venue rules after dark.', array( 'Venue permission', 'Light, kit and keeping warm', 'Telling someone where you are' ) ),
			) ),
		'advanced' => array( 'title' => 'Advanced', 'badge' => 'Specimen Hunter', 'icon' => '🏆', 'seo' => 'Advanced Carp Fishing Lessons',
			'intro' => 'Five lessons for experienced anglers targeting bigger carp, with fish welfare at the heart of it.',
			'lessons' => array(
				'specimen-tactics'      => array( 'Specimen carp tactics', 'Planning campaigns for bigger fish.', array( 'Choosing a water', 'Watching and waiting', 'Keeping records' ) ),
				'zig-rigs'              => array( 'Zig rigs', 'Fishing up in the water.', array( 'When carp sit up in the water', 'Setting the depth', 'Venue rules on zigs' ) ),
				'long-range-casting'    => array( 'Long-range casting', 'Distance, accuracy and safety.', array( 'Tackle for distance', 'Casting technique', 'Shock leaders and safety' ) ),
				'seasonal-carp-tactics' => array( 'Season-by-season tactics', 'Adapting through spring, summer, autumn and winter.', array( 'Spring', 'Summer', 'Autumn', 'Winter' ) ),
				'fish-welfare-in-depth' => array( 'Fish welfare in depth', 'Weighing, photos, retention, hot weather and biosecurity.', array( 'Weighing and photos', 'Retention rules', 'Hot weather and low oxygen', 'Stopping the spread of disease' ) ),
			) ),
	);
	foreach ( $L as $lk => $l ) { foreach ( $l['lessons'] as $s => $x ) { if ( null !== ukfd_learn_lesson_body( $s ) ) { $L[ $lk ]['lessons'][ $s ]['built'] = true; } } }
	return $L;
}

/** Built lesson content. Facts carry 'src'; tips are flagged. */
function ukfd_learn_lesson_body( $slug ) {
	$b = array(
		'handling-carp-safely' => array(
			'desc'  => 'Keep it wet, low and quick: a free interactive lesson on unhooking, holding and returning a carp safely, with a 3-question check.',
			'steps' => array(
				array( 'h' => 'Be ready before you land it', 'p' => 'Have your unhooking tools, camera and other essentials ready and close to hand before a fish is on the bank.', 'src' => 'at',
					'reveal' => array( array( 'Which tool do I need?', 'For larger fish such as carp, forceps are better than a disgorger for taking the hook out.', 'at' ), array( 'Could I use barbless hooks?', 'The Angling Trust says to consider barbless hooks, as they make unhooking simpler and safer.', 'at' ) ), 'svg' => 'kit' ),
				array( 'h' => 'Wet hands, wet mat', 'p' => 'Always handle fish with wet hands. This stops you rubbing off the slime that protects them.', 'src' => 'at',
					'reveal' => array( array( 'Do I need a mat?', 'For larger fish such as carp, always use an unhooking mat or cradle, and make sure it is wet before the fish goes on it.', 'at' ), array( 'What if it fought hard?', 'Give it time to rest in the water in your landing net before you handle it.', 'at' ) ), 'svg' => 'mat' ),
				array( 'h' => 'Keep it low and quick', 'p' => 'Keep time out of the water to a minimum. If you hold the fish for a photo, never lift it high off the ground: hold it over a wet mat, a cradle or the water.', 'src' => 'at',
					'reveal' => array( array( 'Setting up a photo?', 'You can keep the fish in the water in your landing net or a floating carp sling while you set up the shot and zero your scales.', 'at' ) ), 'svg' => 'low' ),
				array( 'h' => 'Care before it goes back', 'p' => 'Consider carrying a fish care kit with antiseptic and antibacterial sprays or gels to treat any small injuries.', 'src' => 'at',
					'reveal' => array( array( 'Does the venue have its own rules?', 'There may be extra rules on a water, so check with the landowner or fishery.', 'govl' ) ), 'svg' => 'care' ),
			),
			'tips' => array( 'Lay your mat, forceps and a bucket of lake water out before you cast, so nothing is rushed when a fish comes in.', 'Take off watches and bracelets before handling fish.' ),
			'quiz' => array(
				array( 'Why should your hands be wet when you handle a carp?', array( 'To stop you rubbing off its protective slime', 'To keep the fish cool while you weigh it', 'So the fish doesn’t slip out of your hands' ), 0, 'at' ),
				array( 'Where should you hold a carp for a photo?', array( 'Low, over a wet mat, a cradle or the water', 'Standing up, so the fish is clear of the bank', 'Kneeling, over the dry grass behind your swim' ), 0, 'at' ),
				array( 'A carp has fought hard. What should you do first?', array( 'Let it rest in the water in your landing net', 'Unhook it on the bank as quickly as you can', 'Weigh it straight away before it recovers' ), 0, 'at' ),
			),
			'more' => array( 'Carp Fishing For Beginners', '/carp-fishing-for-beginners/' ),
		),
		'rod-licences-and-rules' => array(
			'desc'  => 'When you need a rod licence, free junior licences, permission to fish and close seasons. A free interactive lesson with a quick check.',
			'steps' => array(
				array( 'h' => 'Do I need a rod licence?', 'p' => 'In England and Wales you must have a rod licence to fish for freshwater fish, such as carp, if you are aged 13 or older.', 'src' => 'govw',
					'reveal' => array( array( 'Even on a private lake?', 'Yes. It includes fishing on private land, such as angling club waters or private fishing lakes.', 'govl' ), array( 'What if I can’t show one?', 'You can be fined up to £2,500 if you cannot show a valid rod licence when asked.', 'govl' ), array( 'Fishing in Wales?', 'Natural Resources Wales doesn’t sell licences itself: you buy the same licence on GOV.UK.', 'nrwl' ) ), 'svg' => 'licence' ),
				array( 'h' => 'Children and juniors', 'p' => 'Children under 13 do not need a licence. Anglers aged 13 to 16 need a junior licence, and junior licences are free. It’s free, but you still need to get one on GOV.UK before you fish.', 'src' => 'govl',
					'reveal' => array( array( 'Does a parent or carer need one?', 'Carers who are with someone fishing do not need a licence unless they are fishing themselves.', 'govl' ) ), 'advice' => 'Our advice: if you’re under 16, go fishing with a responsible adult. That’s our recommendation, not a law.', 'svg' => 'junior' ),
				array( 'h' => 'Permission to fish', 'p' => 'A rod licence isn’t enough on its own. You also need permission from the land or fishery owner, which is usually a fishing permit or day ticket.', 'src' => 'govl',
					'reveal' => array( array( 'Any other rules?', 'You must follow national and local rod fishing byelaws, and there may be extra rules in some areas, so check with the landowner.', 'govl' ) ), 'svg' => 'ticket' ),
				array( 'h' => 'Close seasons', 'p' => 'You cannot fish for coarse fish, including carp, on any river in England and Wales from 15 March to 15 June.', 'src' => 'govw',
					'reveal' => array( array( 'What about lakes and canals?', 'You can fish for coarse fish on most enclosed stillwaters and canals all year. Read the local byelaws to check your area.', 'govw' ), array( 'Can a lake set its own close season?', 'Yes. Privately owned waters can have their own close seasons.', 'govw' ), array( 'Anything different in Wales?', 'In Wales, stillwaters and canals have no coarse close season except certain SSSIs.', 'nrws' ) ), 'svg' => 'calendar' ),
				array( 'h' => 'Scotland and Northern Ireland', 'p' => 'There are different rules for fishing in the rest of Scotland and in Northern Ireland.', 'src' => 'govl',
					'reveal' => array( array( 'Northern Ireland', 'You need a rod licence plus a permit or day ticket. A Great Britain fishing licence does not let you fish in Northern Ireland.', 'nie' ), array( 'Young anglers in Northern Ireland', 'Under-12s don’t need a coarse rod licence to use up to two rods.', 'nic' ) ), 'svg' => 'map' ),
			),
			'tips' => array( 'Keep your licence confirmation on your phone so you can show it on the bank.' ),
			'quiz' => array(
				array( 'You’re 14 and going to a private carp lake in England. What do you need?', array( 'A free junior rod licence, plus permission such as a day ticket', 'Only a day ticket, as private lakes don’t need a licence', 'A full adult rod licence' ), 0, 'govl' ),
				array( 'Can you fish for carp on a river in England on 1 April?', array( 'No, it’s the river close season (15 March to 15 June)', 'Yes, the close season only applies to lakes', 'Yes, if you return every fish' ), 0, 'govw' ),
				array( 'Does a GB rod licence let you fish in Northern Ireland?', array( 'No, you need a Northern Ireland licence plus a permit or day ticket', 'Yes, a GB licence covers the whole UK', 'Yes, but only for coarse fish' ), 0, 'nie' ),
			),
			'more' => array( 'Carp waters open all year', '/guides/carp-waters-open-all-year/' ),
		),
	);
	if ( ! isset( $b[ $slug ] ) && function_exists( 'ukfd_learn_lessons_1651' ) ) { static $m = null; $m = $m ?? ukfd_learn_lessons_1651(); return $m[ $slug ] ?? null; }
	return $b[ $slug ] ?? null;
}
