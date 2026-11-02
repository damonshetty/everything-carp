<?php
/**
 * 1.6.51 LEARN: the 17 lessons that were "Coming soon". Same shape as ukfd_learn_lesson_body().
 * Rules: every legal/regulatory/welfare fact carries an official or primary source key (see ukfd_learn_src()).
 * A step with 'src' => '' is plain general wording (what a piece of kit is), no legal or safety claim.
 * Tactics opinions live in 'tips' only, hidden behind UKFD_LEARN_TIPS until Damon checks them.
 * Age wording is advice, never law.
 */
defined( 'ABSPATH' ) || exit;

function ukfd_learn_lessons_1651() {
	$adult = 'Our advice: if you’re under 16, go fishing with a responsible adult. That’s our recommendation, not a law.';
	return array(
	/* ---------------- Beginner ---------------- */
	'tackle-basics' => array(
		'desc'  => 'The kit a carp angler needs, from rods and nets to an unhooking mat and forceps, and the tackle rules you must follow. Free interactive lesson.',
		'steps' => array(
			array( 'h' => 'Strong enough for carp', 'p' => 'Large fish like carp need strong gear. Using sensible tackle helps you land the fish quickly and safely.', 'src' => 'at',
				'reveal' => array( array( 'How many rods can I use?', 'A standard coarse licence lets you use up to 2 rods for freshwater fish such as carp. A 12-month licence can cover up to 3 rods. The venue may have its own limit.', 'govty' ) ), 'svg' => '🎣|rod, reel and strong line' ),
			array( 'h' => 'A net big enough', 'p' => 'Your landing net should be large enough for the biggest fish you are likely to catch, with soft, knotless mesh.', 'src' => 'at',
				'reveal' => array( array( 'Is that a rule or advice?', 'It’s also the law: in England and Wales you cannot use a landing net with knotted or metal meshes.', 'govt' ) ), 'svg' => 'kit' ),
			array( 'h' => 'Unhooking kit', 'p' => 'Never fish without the means to take a hook out without hurting the fish. For larger fish such as carp, forceps are better than a disgorger, and you should always use an unhooking mat or cradle.', 'src' => 'at',
				'reveal' => array( array( 'Anything else for the fish?', 'A fish care kit with antiseptic sprays or gels lets you treat small injuries before you return a fish.', 'at' ) ), 'svg' => 'mat' ),
			array( 'h' => 'Weights and safety kit', 'p' => 'Lead weights are only allowed if they are 0.06 grams or less, or more than 28.35 grams (over 1 ounce). Lead is toxic to birds.', 'src' => 'govt',
				'reveal' => array( array( 'What about me?', 'Carry basic first aid, a charged phone and hand sanitiser to use before you eat and at the end of the session.', 'at' ) ), 'svg' => '🧰|first aid, phone, sanitiser' ),
		),
		'tips' => array( 'A 12ft rod with a 2.75lb–3lb test curve suits most UK carp lakes for a beginner.', 'Pack a bucket so you can keep the unhooking mat wet.' ),
		'quiz' => array(
			array( 'What kind of mesh can your landing net have?', array( 'Soft, knotless mesh', 'Knotted mesh, as long as it’s fine', 'Metal mesh, for strength' ), 0, 'govt' ),
			array( 'Which tool is better for unhooking a carp?', array( 'Forceps', 'A disgorger', 'Long-handled pliers' ), 0, 'at' ),
			array( 'How many rods does a standard coarse rod licence cover for carp?', array( 'Up to 2', 'Up to 3', 'Only 1' ), 0, 'govty' ),
		),
		'more' => array( 'Carp Fishing For Beginners', '/carp-fishing-for-beginners/' ),
	),
	'your-first-carp-rig' => array(
		'desc'  => 'What a carp rig does, how a simple hair rig holds the bait, and how to keep your lead set-up safe for fish. Free interactive lesson with a quick check.',
		'steps' => array(
			array( 'h' => 'What a rig does', 'p' => 'A rig is the business end of your line: the hook, the short length of line it is tied to (the hooklength) and the weight (lead) that takes it out and holds it on the bottom.', 'src' => '',
				'reveal' => array( array( 'Are some rigs banned?', 'Always check local rules about which rigs are allowed at each fishery or club.', 'at' ) ), 'svg' => '🪝|hook · hooklength · lead' ),
			array( 'h' => 'The hair rig', 'p' => 'On a hair rig the bait sits on a short loop of line (the hair) just below the hook, rather than on the hook itself, so the hook point is left clear.', 'src' => '',
				'reveal' => array( array( 'Barbed or barbless?', 'The Angling Trust says to consider barbless hooks, as they make unhooking simpler and safer..', 'at' ) ), 'svg' => '🪝|bait on the hair, point clear' ),
			array( 'h' => 'Leads that release safely', 'p' => 'With bolt rigs or semi-fixed leads, make sure the lead can slip free if it snags or tangles, and that a line break can never leave a fish tethered.', 'src' => 'at',
				'reveal' => array( array( 'Which line should be weaker?', 'Where possible, use a hooklength with a lower breaking strain than the main line, so as little line as possible is lost if you snag.', 'at' ) ), 'svg' => '⚓|lead must slip free' ),
			array( 'h' => 'Check your rig and line', 'p' => 'Check your main line regularly for wear and damage. Remove and dispose of damaged line carefully, and recycle used line.', 'src' => 'at',
				'reveal' => array( array( 'Why does line matter so much?', 'Discarded fishing line is particularly hazardous to wildlife.', 'at' ) ), 'svg' => '♻️|check, replace, recycle' ),
		),
		'tips' => array( 'Start with a size 8 wide-gape hook and a 15–20cm coated braid hooklength.', 'Test every rig in the margin first and watch how it settles.' ),
		'quiz' => array(
			array( 'With a semi-fixed lead, what must happen if the line snaps?', array( 'The lead must be able to slip free so no fish is left tethered', 'The lead should stay locked on so you don’t lose it', 'The hooklength should break first and leave the lead on' ), 0, 'at' ),
			array( 'Where possible, the hooklength should be…', array( 'Weaker than the main line', 'Stronger than the main line', 'The same strength as the main line' ), 0, 'at' ),
			array( 'Before using a rig at a new venue, you should…', array( 'Check the local rules on which rigs are allowed', 'Use the rig that caught on your last water', 'Copy the rig the angler next to you is using' ), 0, 'at' ),
		),
		'more' => array( 'Rigs and methods', '/rigs-methods/' ),
		'also' => array( 'Cheap lakes to try it', '/first-carp-lake-under-10/' ), // 1.6.62
	),
	'carp-baits' => array(
		'desc'  => 'Common carp baits, the bait rules you must follow in England and Wales, and how to keep birds and wildlife safe from your bait. Free interactive lesson.',
		'steps' => array(
			array( 'h' => 'Common carp baits', 'p' => 'Popular carp baits include boilies (round, rolled baits), pellets, sweetcorn and particles such as hemp.', 'src' => '',
				'reveal' => array( array( 'Can a venue ban a bait?', 'Yes. Almost all clubs and fisheries have rules you need to follow, often on a sign, your ticket or the club website. Read them before you start.', 'at' ) ), 'svg' => '🟤|boilies · pellets · corn' ),
			array( 'h' => 'Baits you must not use', 'p' => 'In England and Wales you must not use crayfish as bait, or use a fish you have taken as bait unless you are on the same water where you caught it.', 'src' => 'govt',
				'reveal' => array(), 'svg' => '🚫|no crayfish bait' ),
			array( 'h' => 'Keep bait away from wildlife', 'p' => 'Never leave rods on the bank with hooks still baited, as birds or animals could pick them up. Watch out for birds taking surface baits.', 'src' => 'at',
				'reveal' => array( array( 'Where do birds cause most trouble?', 'Take extra care where people feed ducks and other waterfowl: the birds may expect food and are more likely to get tangled.', 'at' ) ), 'svg' => '🦆|watch for birds' ),
		),
		'tips' => array( 'Tiger nuts and other particles must be soaked and boiled properly before use; many venues ban raw or unprepared particles.', 'Pick one boilie and stick with it instead of changing every trip.', 'Sweetcorn is a cheap, bright bait that catches carp everywhere.' ),
		'quiz' => array(
			array( 'Which of these must you not use as bait in England and Wales?', array( 'Crayfish', 'Sweetcorn', 'Pellets' ), 0, 'govt' ),
			array( 'You need to leave your swim for a few minutes. What should you do with baited rigs?', array( 'Reel in and take the bait off', 'Leave them in the water with the alarms on', 'Lay the rods on the bank, still baited' ), 0, 'at' ),
			array( 'Where will you usually find a venue’s bait rules?', array( 'On a sign, your ticket or the club website', 'On the rod licence', 'On the Environment Agency byelaws only' ), 0, 'at' ),
		),
		'more' => array( 'Bait and product reviews', '/product-bait-reviews/' ),
	),
	'finding-carp' => array(
		'desc'  => 'Choosing a safe, snag-aware swim, checking for power lines and understanding warm water and oxygen. Free interactive carp fishing lesson.',
		'steps' => array(
			array( 'h' => 'Is the swim safe?', 'p' => 'Check your fishing spot is safe before you fish. Banks can erode, so a place that was safe before may not be safe now.', 'src' => 'at',
				'reveal' => array(), 'svg' => '👀|check the bank first' ),
			array( 'h' => 'Look up', 'p' => 'Do not fish within 30 metres of overhead power lines unless the venue has a risk assessment that says otherwise. Carbon rods conduct electricity, and it can jump gaps.', 'src' => 'ena',
				'reveal' => array( array( 'Line caught on a power line?', 'Do not try to free it. Tell the electricity company, the landowner or a club official.', 'ena' ) ), 'svg' => '⚡|30 m from power lines' ),
			array( 'h' => 'Avoid snags', 'p' => 'Choose your swim with care to reduce the risk of snagging bankside trees, plants and underwater obstructions.', 'src' => 'at',
				'reveal' => array( array( 'What if I lose a rig?', 'If you can’t recover it safely, report lost line or tackle to the bailiff or fishery owner.', 'at' ) ), 'svg' => '🌳|steer clear of snags' ),
			array( 'h' => 'Warm water holds less oxygen', 'p' => 'As temperatures rise, water holds less dissolved oxygen, and shallow water heats up more quickly.', 'src' => 'at',
				'reveal' => array(), 'svg' => '🌡️|warm water, less oxygen' ),
		),
		'tips' => array( 'Look for bubbles, coloured water and fish showing before you set up.', 'Carp often follow a warm wind to the bank it blows into.', 'Walk round the whole lake before choosing a swim.' ),
		'quiz' => array(
			array( 'How far from overhead power lines should you fish by default?', array( 'At least 30 metres', 'At least 5 metres', 'At least 10 metres' ), 0, 'ena' ),
			array( 'Your line is caught on a power line. What do you do?', array( 'Leave it and tell the electricity company, landowner or club', 'Pull it free with a sharp tug', 'Knock it off with your landing net pole' ), 0, 'ena' ),
			array( 'What happens to dissolved oxygen as water warms up?', array( 'It goes down', 'It goes up', 'It stays the same' ), 0, 'at' ),
		),
		'more' => array( 'Carp Fishing For Beginners', '/carp-fishing-for-beginners/' ),
	),
	'playing-and-landing' => array(
		'desc'  => 'Staying in control from the bite to the net: rods within reach, the right landing net and letting a tired carp rest. Free interactive lesson.',
		'steps' => array(
			array( 'h' => 'Stay with your rods', 'p' => 'It’s illegal to leave a rod and line in the water unattended or where you do not have enough control over it.', 'src' => 'govt',
				'reveal' => array( array( 'Why else does it matter?', 'An unattended rod can let a hooked fish get snagged, and birds can get tangled or take the bait.', 'at' ) ), 'svg' => '🎣|always in reach' ),
			array( 'h' => 'Play it with sensible tackle', 'p' => 'Carp need strong gear, so you can land them without a long, exhausting fight. Fish use up oxygen when they fight.', 'src' => 'at',
				'reveal' => array(), 'svg' => '💪|strong, steady pressure' ),
			array( 'h' => 'Into the net', 'p' => 'Use a landing net big enough for the largest fish you are likely to catch, with soft, knotless mesh.', 'src' => 'at',
				'reveal' => array( array( 'It fought hard. Now what?', 'Let it rest in the water in your landing net before you handle it.', 'at' ) ), 'svg' => '🥅|big, knotless net' ),
		),
		'tips' => array( 'Set the clutch so line pulls off under steady pressure before you cast.', 'Keep the rod low and to the side to steer a carp away from snags.', 'Let the carp come to the net; don’t chase it with the net.' ),
		'quiz' => array(
			array( 'Can you leave a rod in the water while you walk to the car?', array( 'No, it’s illegal to leave a rod unattended', 'Yes, if the bite alarm is switched on', 'Yes, if a friend in the next swim can hear it' ), 0, 'govt' ),
			array( 'Why use strong tackle for carp?', array( 'So the fight is shorter and safer for the fish', 'So you can cast further', 'So you can use smaller hooks' ), 0, 'at' ),
			array( 'What should you do with a carp that fought hard?', array( 'Let it rest in the water in the net', 'Lift it straight onto the mat', 'Put it in a keepnet to recover' ), 0, 'at' ),
		),
		'more' => array( 'Carp Fishing For Beginners', '/carp-fishing-for-beginners/' ),
	),
	'etiquette-and-safety' => array(
		'desc'  => 'Being a good neighbour on the bank, clearing litter and line, and staying safe near water, power lines and in storms. Free interactive lesson.',
		'steps' => array(
			array( 'h' => 'Respect everyone', 'p' => 'Say hello, share the space and treat others as you would like to be treated. Leave gates as you find them and don’t block gateways when you park.', 'src' => 'at',
				'reveal' => array(), 'svg' => '🤝|share the bank' ),
			array( 'h' => 'Litter and line', 'p' => 'Never drop litter or leave tackle behind. Clear up before you leave, even if it isn’t yours, and recycle old line.', 'src' => 'at',
				'reveal' => array( array( 'Seen illegal fishing?', 'Don’t approach anyone. Report it to the Environment Agency on 0800 807060 and tell the bailiff or fishery owner.', 'at' ) ), 'svg' => '♻️|take it home' ),
			array( 'h' => 'Weather and power lines', 'p' => 'Never fish during a thunderstorm: carbon rods are good conductors of electricity. Carry rods flat and level with the ground near power lines.', 'src' => 'at',
				'reveal' => array( array( 'Before you go', 'Check the weather forecast, and tell someone where you are going and when you’ll be back.', 'at' ) ), 'svg' => '⛈️|no fishing in storms' ),
			array( 'h' => 'Sharp kit, hooks and bait boats', 'p' => 'Carry knives and scissors closed or in a case, and ask an adult to help you use them. If a hook goes into your skin, don’t pull it out: get help from an adult or a first aider.', 'src' => 'own',
				'reveal' => array( array( 'Bait boats and drinks', 'Check the venue rules before using a bait boat, and never wade in to fetch one or any other snagged kit. No alcohol on the bank for under-18s, and never mix drink with water or night fishing.', 'own' ) ), 'svg' => '✂️|closed and in a case' ),
			array( 'h' => 'If someone falls in', 'p' => 'If you see someone in trouble in the water, don’t go in yourself. Call 999 and look for something that floats to throw to them.', 'src' => 'mets',
				'reveal' => array( array( 'If I fall in?', 'Fight the urge to thrash around. Lean back, float until you can control your breathing, then call for help or swim to safety.', 'mets' ) ), 'advice' => $adult, 'svg' => '🛟|call 999, throw a float' ),
		),
		'tips' => array( 'Ask before setting up next to someone, and keep your voice and lights low.', 'Take a spare set of clothes in the car.' ),
		'quiz' => array(
			array( 'A thunderstorm starts. What should you do?', array( 'Stop fishing: carbon rods conduct electricity', 'Keep fishing but hold the rod low', 'Keep fishing under an umbrella' ), 0, 'at' ),
			array( 'You see someone fall in. What should you do?', array( 'Call 999 and throw them something that floats', 'Jump in and pull them out', 'Hold out your rod for them to grab' ), 0, 'mets' ),
			array( 'There is litter in your swim that isn’t yours. What should you do?', array( 'Pick it up if it’s safe and take it home', 'Leave it for the bailiff', 'Leave it, as it isn’t yours' ), 0, 'at' ),
		),
		'more' => array( 'Carp Fishing For Beginners', '/carp-fishing-for-beginners/' ),
	),
	/* ---------------- Moderate ---------------- */
	'more-carp-rigs' => array(
		'desc'  => 'Choosing rigs beyond the basic hair rig and keeping every lead system fish-safe, with the lead weight rules for England and Wales. Free interactive lesson.',
		'steps' => array(
			array( 'h' => 'Venue rules first', 'p' => 'Always check local rules about which rigs are allowed at each fishery or club before you choose a set-up.', 'src' => 'at',
				'reveal' => array(), 'svg' => '📋|check the rig rules' ),
			array( 'h' => 'Fish-safe lead systems', 'p' => 'Whatever the rig, make sure the lead can slip free if it snags or tangles, and that a line break cannot leave a fish tethered.', 'src' => 'at',
				'reveal' => array( array( 'Fishing near snags?', 'Consider a weaker lead link to cut the amount of tackle you lose.', 'at' ) ), 'svg' => '⚓|lead must release' ),
			array( 'h' => 'Lead weight rules', 'p' => 'You can only use lead weights of 0.06 grams or less, or more than 28.35 grams (just over 1 ounce). Check any small weights you add to a rig.', 'src' => 'govt',
				'reveal' => array( array( 'Why the rule?', 'Lead is toxic to birds. If you use lead dust shot, keep it in spill-proof containers.', 'govt' ) ), 'svg' => '⚖️|lead: tiny or over 1 oz' ),
		),
		'tips' => array( 'A helicopter or chod rig presents a bait over weed or silt; only use them where the venue allows.', 'Fish a chod with the top bead free to slide off if the line breaks.', 'Match the rig to the lakebed you found with the marker.' ),
		'quiz' => array(
			array( 'Can you use a 10 gram lead weight in England?', array( 'No, lead between 0.06 g and 28.35 g isn’t allowed', 'Yes, any lead weight is allowed', 'Yes, but only on stillwaters' ), 0, 'govt' ),
			array( 'What must any lead system do if the line snaps?', array( 'Let the lead come free so no fish is tethered', 'Hold the lead firmly on the line', 'Keep the hooklength attached to the lead' ), 0, 'at' ),
			array( 'Before using a chod or helicopter rig on a new water you should…', array( 'Check the venue rules', 'Check the weather forecast', 'Check your rod licence' ), 0, 'at' ),
		),
		'more' => array( 'Rigs and methods', '/rigs-methods/' ),
	),
	'pva-bags-and-sticks' => array(
		'desc'  => 'What PVA is, how bags and sticks put bait next to your hook, and the venue and litter rules to follow. Free interactive carp fishing lesson.',
		'steps' => array(
			array( 'h' => 'What PVA is', 'p' => 'PVA is a material that dissolves in water. Anglers use PVA bags, mesh and string to put a small pile of free bait right next to the hookbait.', 'src' => '',
				'reveal' => array( array( 'Is it allowed everywhere?', 'Venues set their own rules. Read the fishery or club rules before you start.', 'at' ) ), 'svg' => '💧|dissolves in water' ),
			array( 'h' => 'Bags, sticks and mesh', 'p' => 'A bag holds a handful of pellets or crumb around the lead and hook. A stick is a narrow tube of mesh threaded onto the hooklength.', 'src' => '',
				'reveal' => array(), 'svg' => '🛍️|bag · stick · mesh' ),
			array( 'h' => 'Leave nothing behind', 'p' => 'Never drop litter or leave tackle. Take spare PVA packs, wrappers and offcuts of line home with you.', 'src' => 'at',
				'reveal' => array( array( 'Does tackle matter to wildlife?', 'Yes. Dispose of tackle safely to avoid harming wildlife.', 'govt' ) ), 'svg' => '♻️|pack it out' ),
		),
		'tips' => array( 'Keep PVA dry in a sealed tub; damp hands will melt it.', 'Use oily or dry baits only; water-based liquids melt PVA.', 'Test one bag in the margin to see how fast it dissolves.' ),
		'quiz' => array(
			array( 'Who decides whether PVA can be used at a lake?', array( 'The fishery or club rules', 'The Environment Agency byelaws', 'Your rod licence' ), 0, 'at' ),
			array( 'What should you do with empty PVA packs and line offcuts?', array( 'Take them home', 'Put them in the bankside hedge', 'Burn them on the bank' ), 0, 'at' ),
			array( 'Why dispose of tackle carefully?', array( 'To avoid harming wildlife', 'Because tackle is recycled into bait', 'So other anglers can’t copy your rig' ), 0, 'govt' ),
		),
		'more' => array( 'Rigs and methods', '/rigs-methods/' ),
	),
	'spodding-and-baiting' => array(
		'desc'  => 'Getting bait out with a spod rod, how spod rods count towards your rod licence, and following venue baiting rules. Free interactive lesson.',
		'steps' => array(
			array( 'h' => 'Spods and spombs', 'p' => 'A spod (or spomb) is a container cast on a separate rod to put loose bait out over your hook spot.', 'src' => '',
				'reveal' => array( array( 'Does a spod rod count as one of my rods?', 'Spod rods are not affected by rod licence limits unless they have hooks attached.', 'govty' ) ), 'svg' => '🚀|spod rod, no hooks' ),
			array( 'h' => 'Venue baiting rules', 'p' => 'Almost all club waters and fisheries have rules you need to follow, often on a sign, your ticket or the club website. Read them before you start.', 'src' => 'at',
				'reveal' => array(), 'svg' => '📋|read the rules' ),
			array( 'h' => 'Cast with care', 'p' => 'Casting without care for what is around you can easily cause an accident. Make sure nobody is behind you or nearby.', 'src' => 'at',
				'reveal' => array( array( 'Insurance?', 'The Angling Trust says all anglers should have public liability insurance in case of an accident.', 'at' ) ), 'svg' => '👀|look before you cast' ),
		),
		'tips' => array( 'Little and often beats a huge bed of bait, especially in cold water.', 'Clip up the spod rod to the same distance as your hook rod.', 'Watch for birds diving on floating or shallow bait.' ),
		'quiz' => array(
			array( 'Does a spod rod with no hook count towards your licence rod limit?', array( 'No, not unless it has hooks', 'Yes, every rod counts', 'Only on a 12-month licence' ), 0, 'govty' ),
			array( 'Where will you find baiting rules?', array( 'On the sign, your ticket or the club website', 'On your rod licence', 'In the national byelaws only' ), 0, 'at' ),
			array( 'Before you cast a spod, you should…', array( 'Check nobody is behind or near you', 'Fill it to the brim', 'Tighten your clutch fully' ), 0, 'at' ),
		),
		'more' => array( 'Rigs and methods', '/rigs-methods/' ),
	),
	'marker-float-work' => array(
		'desc'  => 'Using a marker rod to find depth and lakebed features, how marker rods count for your licence and casting safely. Free interactive lesson.',
		'steps' => array(
			array( 'h' => 'What a marker rod does', 'p' => 'A marker rod uses a buoyant float and a lead to find the depth and feel what the lakebed is like (silt, gravel or weed).', 'src' => '',
				'reveal' => array( array( 'Does it count as one of my rods?', 'Marker rods are not affected by rod licence limits unless they have hooks attached.', 'govty' ) ), 'svg' => '📍|float + lead, no hook' ),
			array( 'h' => 'Check the venue allows it', 'p' => 'Almost all club waters and fisheries have rules you need to follow. Read them before you start.', 'src' => 'at',
				'reveal' => array(), 'svg' => '📋|read the rules' ),
			array( 'h' => 'Cast safely, clear up', 'p' => 'Look round before every cast. If you lose a float or line in a snag and cannot get it back safely, report it to the bailiff or fishery owner.', 'src' => 'at',
				'reveal' => array(), 'svg' => '⚡|look up, look round' ),
		),
		'tips' => array( 'Count the turns of the reel as the float rises to measure depth.', 'A smooth, firm “donk” as the lead lands usually means gravel; a soft landing means silt.', 'Clip up once you find a spot so every cast goes the same distance.' ),
		'quiz' => array(
			array( 'Does a marker rod with no hook count towards your rod limit?', array( 'No, not unless it has hooks', 'Yes, it counts as one rod', 'Only if it’s left in the water' ), 0, 'govty' ),
			array( 'Your marker float snags and you can’t free it safely. What do you do?', array( 'Report it to the bailiff or fishery owner', 'Wade out to free it', 'Pull until the line snaps and leave it' ), 0, 'at' ),
			array( 'What should you check before using a marker at a new water?', array( 'The venue rules', 'The water temperature', 'The rod licence type' ), 0, 'at' ),
		),
		'more' => array( 'Rigs and methods', '/rigs-methods/' ),
	),
	'reading-the-weather' => array(
		'desc'  => 'High and low pressure, what drives the wind, warm water and oxygen, and staying safe in storms. Weather basics for carp anglers in a free lesson.',
		'steps' => array(
			array( 'h' => 'High and low pressure', 'p' => 'Generally, high pressure brings settled weather with light winds, while low pressure brings unsettled weather with cloud and rain.', 'src' => 'metp',
				'reveal' => array( array( 'Which way does the wind go round?', 'In the northern hemisphere, wind blows clockwise around high pressure and anticlockwise around low pressure.', 'metp' ) ), 'svg' => '🌀|high = settled · low = unsettled' ),
			array( 'h' => 'What makes it windy', 'p' => 'The greater the difference in pressure between two places, the stronger the wind.', 'src' => 'metw',
				'reveal' => array(), 'svg' => '💨|bigger difference, stronger wind' ),
			array( 'h' => 'Water temperature', 'p' => 'Warm water holds less oxygen. Carp cope better than many fish, but take extra care with handling in hot weather. A thermometer lets you check.', 'src' => 'at',
				'reveal' => array(), 'svg' => '🌡️|carry a thermometer' ),
			array( 'h' => 'Storms and floods', 'p' => 'Check the forecast before you go. Never fish in a thunderstorm, and remember heavy rain can make banks unsafe.', 'src' => 'at',
				'reveal' => array(), 'svg' => '⛈️|check before you go' ),
		),
		'tips' => array( 'Carp often feed hard on the first day of a new warm south-westerly wind.', 'Sudden pressure drops can switch fish on; long, bright high pressure can slow them down.', 'Note the weather in a diary each trip and look for patterns.' ),
		'quiz' => array(
			array( 'What weather does high pressure usually bring?', array( 'Settled, with light winds', 'Unsettled, with cloud and rain', 'Strong winds and storms' ), 0, 'metp' ),
			array( 'What makes the wind stronger?', array( 'A bigger difference in pressure between places', 'High pressure sitting over the lake', 'A smaller difference in pressure between places' ), 0, 'metw' ),
			array( 'In the northern hemisphere, which way does wind blow around low pressure?', array( 'Anticlockwise', 'Clockwise', 'Straight into the centre' ), 0, 'metp' ),
		),
		'more' => array( 'Carp waters open all year', '/guides/carp-waters-open-all-year/' ),
	),
	'night-fishing-safety' => array(
		'desc'  => 'Permission to night fish, staying with your rods after dark, telling someone your plans and water safety at night. Free interactive carp lesson.',
		'steps' => array(
			array( 'h' => 'Permission first', 'p' => 'You need permission from whoever owns or has the fishing rights to the water. Almost all clubs and fisheries have their own rules, so check what yours say about night fishing.', 'src' => 'at',
				'reveal' => array(), 'svg' => '🌙|check night rules' ),
			array( 'h' => 'Stay in control of your rods', 'p' => 'It’s illegal to leave a rod and line in the water unattended or without enough control, at night as in the day.', 'src' => 'govt',
				'reveal' => array(), 'svg' => '🎣|rods within reach' ),
			array( 'h' => 'Tell someone', 'p' => 'Let someone know where you are fishing and when you expect to be back, and tell them if plans change. Take a charged phone and know who to call.', 'src' => 'at',
				'reveal' => array( array( 'Know exactly where you are', 'A map, an OS locate app or what3words helps you tell the emergency services where you are.', 'at' ) ), 'advice' => $adult, 'svg' => '📱|share your plans' ),
			array( 'h' => 'Water and power lines in the dark', 'p' => 'Overhead power lines are often difficult to see, particularly at night. Look out for warning signs and keep well away from lines.', 'src' => 'ena',
				'reveal' => array( array( 'If you fall in', 'Lean back and float until you can control your breathing, then call for help or swim to safety.', 'mets' ) ), 'svg' => '⚡|look up, even at night' ),
		),
		'tips' => array( 'Use a red head torch to keep your night vision and not disturb others.', 'Set everything up in daylight.', 'Pack warm layers; it gets colder than you expect.' ),
		'quiz' => array(
			array( 'Can you leave your rods out while you sleep in the car?', array( 'No, rods must not be left unattended', 'Yes, if the bite alarms are on', 'Yes, if the venue allows night fishing' ), 0, 'govt' ),
			array( 'Before a night session you should…', array( 'Tell someone where you are and when you’ll be back', 'Only tell the bailiff', 'Tell someone only if you’re fishing alone' ), 0, 'at' ),
			array( 'Why are power lines more dangerous at night?', array( 'They are harder to see', 'They carry more electricity at night', 'Dew makes them sag lower' ), 0, 'ena' ),
		),
		'more' => array( 'Carp Fishing For Beginners', '/carp-fishing-for-beginners/' ),
	),
	/* ---------------- Advanced ---------------- */
	'specimen-tactics' => array(
		'desc'  => 'Planning for bigger carp: choosing a water, the rules on taking and moving fish, and keeping records. Free interactive lesson for experienced anglers.',
		'steps' => array(
			array( 'h' => 'Choosing a water', 'p' => 'You need permission from whoever owns or has the fishing rights. That usually means a club membership or a day ticket.', 'src' => 'at',
				'reveal' => array(), 'svg' => '🗺️|permission first' ),
			array( 'h' => 'Big fish stay put', 'p' => 'You can be fined if you remove fish from privately owned waters without the owner’s written permission. From rivers, the only common carp you can take are small ones up to 20cm, within a daily limit of 15 small fish.', 'src' => 'govs',
				'reveal' => array(), 'svg' => '🏆|return them' ),
			array( 'h' => 'Never move fish', 'p' => 'Without a permit it’s against the law to put any fish into a fishery or to carry fish meant for putting into one. Introducing fish without a permit can lead to a fine of up to £50,000.', 'src' => 'govmv',
				'reveal' => array(), 'svg' => '🚫|no moving fish' ),
		),
		'tips' => array( 'Spend more time watching than fishing on a new water.', 'Keep a diary of dates, swims, weather and captures.', 'Bait a few spots regularly if the venue allows it.' ),
		'quiz' => array(
			array( 'Can you take a carp home from a private lake?', array( 'No, not without the owner’s written permission', 'Yes, if it’s under 20cm', 'Yes, if you have a rod licence' ), 0, 'govs' ),
			array( 'Is it legal to move a carp from one lake to another without a permit?', array( 'No, it’s against the law', 'Yes, if both lakes have the same owner', 'Yes, if the fish is kept in lake water' ), 0, 'govmv' ),
			array( 'What do you need before fishing a club water?', array( 'Permission, such as club membership, plus a rod licence', 'Just a rod licence', 'Just a club membership' ), 0, 'at' ),
		),
		'more' => array( 'Specimen hunters', '/specimen-hunters/' ),
	),
	'zig-rigs' => array(
		'desc'  => 'Fishing a bait up in the water with a zig rig, safe lead set-ups, venue rules and keeping birds away from shallow baits. Free interactive lesson.',
		'steps' => array(
			array( 'h' => 'What a zig rig is', 'p' => 'A zig rig uses a long hooklength and a buoyant bait so the hookbait sits up in the water, away from the bottom.', 'src' => '',
				'reveal' => array( array( 'Is it allowed?', 'Always check local rules about which rigs are allowed at each fishery or club.', 'at' ) ), 'svg' => '🎈|bait up in the water' ),
			array( 'h' => 'Keep it fish-safe', 'p' => 'Long hooklengths must still be fish-safe: the lead should be able to slip free, and a line break must not leave a fish tethered.', 'src' => 'at',
				'reveal' => array(), 'svg' => '⚓|lead must release' ),
			array( 'h' => 'Watch for birds', 'p' => 'Beware of birds swimming into your line or picking up baits near the surface.', 'src' => 'at',
				'reveal' => array(), 'svg' => '🦆|watch for birds' ),
		),
		'tips' => array( 'Start fishing the zig at about three-quarters of the depth, then shallower if nothing happens.', 'Black or bright foam hookbaits both work on zigs.', 'Use a lighter hooklength than your main line.' ),
		'quiz' => array(
			array( 'Before fishing zigs at a new water you should…', array( 'Check the venue rules', 'Check the depth with your zig', 'Ask the angler next door' ), 0, 'at' ),
			array( 'What must a zig rig’s lead system do if the line breaks?', array( 'Let the lead come free', 'Stay fixed to the line', 'Stay attached to the hooklength' ), 0, 'at' ),
			array( 'What should you watch for with baits near the surface?', array( 'Birds taking the bait or swimming into the line', 'Bait sinking too fast', 'The hook rusting' ), 0, 'at' ),
		),
		'more' => array( 'Rigs and methods', '/rigs-methods/' ),
	),
	'long-range-casting' => array(
		'desc'  => 'Casting further without risk: space around you, power lines, line care and the multi-rod rules for England and Wales. Free interactive lesson.',
		'steps' => array(
			array( 'h' => 'Space and safety', 'p' => 'Casting without care for your surroundings can easily cause an accident. Check behind and beside you every time.', 'src' => 'at',
				'reveal' => array( array( 'Am I covered?', 'The Angling Trust says all anglers should have public liability insurance in case of an accident.', 'at' ) ), 'svg' => '👀|clear all round' ),
			array( 'h' => 'Power lines', 'p' => 'Do not fish within 30 metres of overhead power lines unless the venue has assessed it. Electricity can jump gaps, so you don’t have to touch a line to be hurt.', 'src' => 'ena',
				'reveal' => array(), 'svg' => '⚡|30 m clearance' ),
			array( 'h' => 'Line in good condition', 'p' => 'Check your main line regularly for flaws caused by wear and damage, and replace it regularly.', 'src' => 'at',
				'reveal' => array(), 'svg' => '🧵|check and replace' ),
			array( 'h' => 'Rods set out together', 'p' => 'When fishing more than one rod, the butts of the outermost rods must be no more than 3 metres apart.', 'src' => 'govt',
				'reveal' => array(), 'svg' => '↔️|butts within 3 m' ),
		),
		'tips' => array( 'Use a shock leader when casting heavy leads a long way.', 'Practise on a field before trying it on the bank.', 'A smooth, full compression cast beats brute force.' ),
		'quiz' => array(
			array( 'When fishing several rods, how far apart can the outer rod butts be?', array( 'No more than 3 metres', 'No more than 5 metres', 'No more than 10 metres' ), 0, 'govt' ),
			array( 'Do you have to touch a power line to get a shock?', array( 'No, electricity can jump short distances', 'Yes, only by touching it', 'Only if your rod is wet' ), 0, 'ena' ),
			array( 'What should you do with worn or damaged main line?', array( 'Replace it and dispose of the old line carefully', 'Cut out the worn bit and knot it back together', 'Keep using it until it breaks' ), 0, 'at' ),
		),
		'more' => array( 'Rigs and methods', '/rigs-methods/' ),
	),
	'seasonal-carp-tactics' => array(
		'desc'  => 'How the year changes carp fishing: the river close season, hot-weather fish care and cold-water and ice safety in winter. Free interactive lesson.',
		'steps' => array(
			array( 'h' => 'Spring: close season on rivers', 'p' => 'You cannot fish for coarse fish, including carp, on any river in England and Wales from 15 March to 15 June.', 'src' => 'govw',
				'reveal' => array( array( 'And lakes?', 'Most enclosed stillwaters and canals can be fished all year, but check the local byelaws and the venue’s own rules.', 'govw' ) ), 'svg' => 'calendar' ),
			array( 'h' => 'Summer: hot weather', 'p' => 'Warm water holds less oxygen, and fish use up oxygen when they fight. Be extra careful with handling and keep fish in the water as much as possible.', 'src' => 'at',
				'reveal' => array(), 'svg' => '☀️|keep fish wet and quick' ),
			array( 'h' => 'Autumn: heavy rain', 'p' => 'Heavy rain can make banks unsafe. Check the forecast and river levels before you go.', 'src' => 'at',
				'reveal' => array(), 'svg' => '🍂|check levels' ),
			array( 'h' => 'Winter: cold water and ice', 'p' => 'Water below 15°C can cause cold water shock. Never go onto the ice: you cannot know if it will take your weight.', 'src' => 'mets',
				'reveal' => array(), 'svg' => '❄️|never on the ice' ),
		),
		'tips' => array( 'In spring, carp often move into shallow, warming water first.', 'In summer, try surface fishing where the venue allows it.', 'In winter, use less bait and fish fewer, better spots.' ),
		'quiz' => array(
			array( 'Can you fish for carp on an English river on 1 May?', array( 'No, it’s the river close season', 'Yes, the close season ended on 1 April', 'Yes, but only with barbless hooks' ), 0, 'govw' ),
			array( 'In winter, a lake has frozen over. What should you do?', array( 'Never go onto the ice', 'Test the ice near the edge first', 'Only go on where the ice looks thick' ), 0, 'mets' ),
			array( 'Why take extra care with fish in hot weather?', array( 'Warm water holds less oxygen', 'Fish are heavier in summer', 'Fish feed less in summer' ), 0, 'at' ),
		),
		'more' => array( 'Carp waters open all year', '/guides/carp-waters-open-all-year/' ),
	),
	'fish-welfare-in-depth' => array(
		'desc'  => 'Weighing and photos, the legal rules for keepnets and keepsacks, hot-weather care and Check Clean Dry. Free interactive lesson for carp anglers.',
		'steps' => array(
			array( 'h' => 'Weighing and photos', 'p' => 'Keep the fish in the water in your landing net or a floating sling while you set up the photo and zero your scales. Keep time out of water to a minimum.', 'src' => 'at',
				'reveal' => array( array( 'Holding it for a picture', 'Never lift it high off the ground. Hold it low over a wet mat, a cradle or the water.', 'at' ) ), 'svg' => 'low' ),
			array( 'h' => 'Retention rules', 'p' => 'A keepsack must be soft, dark, non-abrasive and water permeable, and hold no more than one fish at a time.', 'src' => 'govt',
				'reveal' => array( array( 'And keepnets?', 'Keepnets must have no knotted or metal mesh, holes smaller than 25mm, and be more than 2 metres long.', 'govt' ) ), 'svg' => '🛍️|one fish per sack' ),
			array( 'h' => 'Hot weather and oxygen', 'p' => 'Large fish that take a long time to land are especially at risk in warm water. Return fish quickly and support them in the water as they recover.', 'src' => 'at',
				'reveal' => array(), 'svg' => '🌡️|quick release' ),
			array( 'h' => 'Check, Clean, Dry', 'p' => 'Check your kit for mud, animals and plants and leave them at the site. Clean it, then dry it for as long as you can: some invasive species survive over two weeks in damp kit.', 'src' => 'ccd',
				'reveal' => array( array( 'Which kit matters most?', 'Nets, unhooking mats, waders and anything else that stays wet.', 'at' ) ), 'svg' => '🧼|check · clean · dry' ),
		),
		'tips' => array( 'Pour lake water over the fish and mat throughout any photo.', 'Avoid retaining carp at all in hot weather.', 'Keep a separate net and mat for each water.' ),
		'quiz' => array(
			array( 'How many fish can you keep in a keepsack at once?', array( 'One', 'Two', 'Up to three' ), 0, 'govt' ),
			array( 'While you set up a photo, where should the fish be?', array( 'In the water in the net or a sling', 'On a wet mat on the bank', 'In a bucket of lake water' ), 0, 'at' ),
			array( 'What are the three steps for stopping invasive species?', array( 'Check, Clean, Dry', 'Rinse, Dry, Store', 'Check, Wash, Pack' ), 0, 'ccd' ),
		),
		'more' => array( 'Specimen hunters', '/specimen-hunters/' ),
	),
	);
}
