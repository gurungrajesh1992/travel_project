<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Destination;
use App\Models\DifficultyLevel;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\GalleryCategory;
use App\Models\GalleryItem;
use App\Models\Guide;
use App\Models\Inquiry;
use App\Models\NewsletterSubscriber;
use App\Models\Tour;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleBooking;
use App\Models\VehicleType;
use App\Models\Wishlist;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Fills every table with enough volume and variety to preview pagination,
 * "show more"/"view more" buttons, review stars, admin moderation queues,
 * booking/payment states, etc. — everything DemoDataSeeder's single sample
 * tour/vehicle can't demonstrate on its own.
 *
 * Opt-in — not part of the default `migrate --seed` flow, run explicitly:
 *   docker compose exec app php artisan db:seed --class=PreviewDataSeeder
 *
 * Safe to re-run: every record is keyed by a deterministic slug/code/email
 * (never fake()-random), matching DemoDataSeeder's firstOrCreate convention,
 * so re-running never duplicates data.
 */
class PreviewDataSeeder extends Seeder
{
    private const REVIEWER_NAMES = [
        'Sarah Mitchell', 'James Cooper', 'Laura Bennett', 'Daniel Kim', 'Emily Clarke',
        'Michael Novak', 'Anna Schmidt', 'Carlos Ruiz', 'Yuki Tanaka', 'Sophie Martin',
        'Tom Harris', 'Isabella Rossi', 'Liam O\'Brien', 'Chloe Dubois', 'Noah Andersen',
        'Grace Wilson', 'Lucas Ferreira', 'Mia Johansson', 'Ethan Walsh', 'Olivia Bakker',
    ];

    private const REVIEWER_COUNTRIES = [
        'United States', 'United Kingdom', 'Germany', 'Australia', 'Canada',
        'France', 'Netherlands', 'Japan', 'Spain', 'Sweden', 'Ireland', 'Italy',
    ];

    private const REVIEW_TEXTS = [
        'An unforgettable trip from start to finish — the guide knew every trail and every teahouse owner by name.',
        'Well organized, great pace for our group, and the views were even better than the photos suggested.',
        'A bit more physically demanding than I expected, but the support team made sure everyone finished safely.',
        'Loved the small group size — it felt personal rather than like a tourist convoy.',
        'Food and accommodation exceeded expectations for how remote the route was.',
        'Would book again in a heartbeat. Communication before the trip was excellent too.',
        'The itinerary had a good balance of challenging days and easier acclimatization stops.',
        'Our guide\'s knowledge of the local culture made this so much more than just a hike.',
        'Logistics were smooth — permits, transfers, and gear rental were all sorted before we arrived.',
        'A genuinely life-changing experience. The sunrise on the last day alone was worth the trip.',
    ];

    private const PAYMENT_METHODS = ['Bank Transfer', 'eSewa', 'Khalti'];

    public function run(): void
    {
        $admin = User::where('email', 'admin@travel-tour.test')->first();

        $destinations = Destination::orderBy('id')->get();
        $difficulties = DifficultyLevel::orderBy('sort_order')->get();
        $trekParent = Category::firstOrCreate(['slug' => 'trekking'], ['name' => 'Trekking', 'status' => true]);
        $tourCategory = Category::firstOrCreate(['slug' => 'tour'], ['name' => 'Tour', 'status' => true]);

        $trekCategories = $this->seedTrekCategories($trekParent);
        $guides = $this->seedGuides();
        $customers = $this->seedCustomers();

        $tours = $this->seedTours($destinations, $difficulties, $guides, $tourCategory, $trekCategories, $customers, $admin);

        $this->seedVehicles($destinations, $customers, $admin);
        $this->seedInquiries($tours, $admin);
        $this->seedCoupons($tours, $trekCategories);
        $this->seedBlog($admin);
        $this->seedGallery($tours);
        $this->seedNewsletter();
        $this->seedWishlist($customers, $tours);
        $this->seedExtraFaqs();
    }

    private function seedTrekCategories(Category $trekParent): Collection
    {
        $subCategories = [
            'Langtang Trek' => 'A quieter alternative to Everest and Annapurna, tracing glacial valleys just north of Kathmandu.',
            'Manaslu Trek' => 'Circle the eighth-highest mountain on earth through remote villages rarely visited by trekkers.',
            'Upper Mustang Trek' => 'Explore the walled city of Lo Manthang and the arid, Tibetan-influenced trails of the former kingdom.',
            'Gokyo Lakes Trek' => 'Turquoise glacial lakes and a climb up Gokyo Ri for one of the best Everest panoramas.',
            'Kanchenjunga Trek' => 'A remote wilderness trek around the world\'s third-highest peak, far from the crowds.',
            'Dolpo Trek' => 'Cross high passes into one of the most isolated trans-Himalayan regions in Nepal.',
        ];

        foreach ($subCategories as $name => $description) {
            Category::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $description, 'parent_id' => $trekParent->id, 'status' => true]
            );
        }

        return Category::where('parent_id', $trekParent->id)->get()->values();
    }

    private function seedGuides(): Collection
    {
        $data = [
            ['name' => 'Dawa Sherpa', 'bio' => 'Award-winning guide specializing in high-altitude expeditions across the Everest region.', 'languages' => 'English, Nepali, Tibetan', 'experience_years' => 15],
            ['name' => 'Kamal Gurung', 'bio' => 'Annapurna region specialist with a passion for community-based tourism.', 'languages' => 'English, Nepali, Gurung', 'experience_years' => 9],
            ['name' => 'Tenzing Lama', 'bio' => 'Certified wilderness first responder leading treks across Langtang and Manaslu.', 'languages' => 'English, Nepali, Hindi', 'experience_years' => 11],
        ];

        $guides = collect();

        foreach ($data as $i => $row) {
            $guides->push(Guide::firstOrCreate(
                ['slug' => Str::slug($row['name'])],
                $row + ['status' => true, 'sort_order' => $i + 1]
            ));
        }

        if ($existing = Guide::where('slug', 'pemba-sherpa')->first()) {
            $guides->prepend($existing);
        }

        return $guides->values();
    }

    private function seedCustomers(): Collection
    {
        $names = [
            'Amit Shrestha', 'Sita Gurung', 'Rajesh Thapa', 'Priya Rai', 'Bikash Tamang',
            'Anjali Karki', 'Suresh Magar', 'Nisha Lama', 'Dipesh Basnet', 'Kritika Adhikari',
            'Rohan Bhandari', 'Sabina Poudel', 'Manish Rana', 'Puja Chettri', 'Bishal Khadka',
        ];
        $countries = ['Nepal', 'India', 'United States', 'United Kingdom', 'Australia', 'Germany'];

        $customers = collect();

        foreach ($names as $i => $name) {
            $customer = User::firstOrCreate(
                ['email' => Str::slug($name, '.').'@example.test'],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'role' => UserRole::Customer,
                    'phone' => '98'.str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT),
                    'country' => $countries[$i % count($countries)],
                    'email_verified_at' => now(),
                ]
            );
            $customer->assignRole('customer');

            if ($i === count($names) - 1) {
                $customer->forceFill(['suspended_at' => now()->subDays(10)])->save();
            }

            $customers->push($customer);
        }

        if ($existing = User::where('email', 'customer@travel-tour.test')->first()) {
            $customers->prepend($existing);
        }

        return $customers->values();
    }

    private function seedTours(
        Collection $destinations,
        Collection $difficulties,
        Collection $guides,
        Category $tourCategory,
        Collection $trekCategories,
        Collection $customers,
        ?User $admin
    ): Collection {
        $adjectives = ['Classic', 'Grand', 'Ultimate', 'Hidden', 'Sacred', 'Wild', 'Majestic', 'Ancient', 'Remote', 'Epic', 'Scenic', 'Legendary'];
        $nouns = ['Adventure', 'Expedition', 'Journey', 'Trail', 'Circuit', 'Discovery', 'Escape', 'Odyssey', 'Passage', 'Quest'];
        $seasons = ['Mar-May, Sep-Nov', 'Oct-Nov', 'Mar-Apr', 'Dec-Feb', 'Year-round'];
        $transportModes = ['On foot', 'Jeep', 'Flight & on foot', 'Private vehicle', 'Local bus'];
        $mealPlans = ['B,L,D', 'B,L', 'Breakfast only', 'Full board'];
        $areas = ['Sherpa village', 'riverside trail', 'mountain pass', 'terraced farmland', 'alpine meadow', 'monastery town'];
        $bookingStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];

        $tours = collect();

        for ($i = 0; $i < 20; $i++) {
            $destination = $destinations[$i % $destinations->count()];
            $isTourCategory = $i < 8;
            $category = $isTourCategory ? $tourCategory : $trekCategories[($i - 8) % $trekCategories->count()];
            $adjective = $adjectives[$i % count($adjectives)];
            $noun = $nouns[$i % count($nouns)];
            $title = "{$destination->name} {$adjective} {$noun}";
            $durationDays = 5 + ($i % 12);
            $basePrice = 400 + (($i * 173) % 2200);

            $tour = Tour::firstOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'primary_destination_id' => $destination->id,
                    'primary_category_id' => $category->id,
                    'difficulty_id' => $difficulties[$i % max($difficulties->count(), 1)]->id ?? null,
                    'guide_id' => $i % 3 === 0 ? null : $guides[$i % $guides->count()]->id,
                    'title' => $title,
                    'short_description' => "A {$adjective} {$noun} through {$destination->name}, blending scenic trails with authentic local culture.",
                    'full_description' => "Discover {$destination->name} on this {$durationDays}-day {$noun}. Days are spent moving between "
                        .$areas[$i % count($areas)].' and '.$areas[($i + 2) % count($areas)]
                        .", with time built in to rest, acclimatize, and take in the surroundings. Small groups, experienced local guides, and a pace that leaves room to actually enjoy the trip.",
                    'duration_days' => $durationDays,
                    'duration_nights' => max(0, $durationDays - 1),
                    'max_altitude' => $isTourCategory ? null : number_format(2800 + $i * 150).'m',
                    'group_size_min' => 1,
                    'group_size_max' => 12,
                    'best_season' => $seasons[$i % count($seasons)],
                    'base_price' => $basePrice,
                    'currency' => 'USD',
                    'total_seats' => 12,
                    'is_featured' => $i % 7 === 0,
                    'booking_mode' => ['instant', 'inquiry', 'both'][$i % 3],
                    'status' => $i % 10 === 9 ? 'draft' : 'published',
                ]
            );

            $tours->push($tour);

            if (! $tour->wasRecentlyCreated) {
                continue;
            }

            $tour->destinations()->syncWithoutDetaching([$destination->id => ['is_primary' => true]]);
            $tour->categories()->syncWithoutDetaching([$category->id => ['is_primary' => true]]);

            $tour->highlights()->createMany([
                ['highlight_text' => 'Guided by an experienced local team throughout the '.$noun, 'sort_order' => 1],
                ['highlight_text' => 'Stay in hand-picked teahouses and lodges along the route', 'sort_order' => 2],
                ['highlight_text' => 'Small group sizes for a more personal experience', 'sort_order' => 3],
            ]);

            foreach (range(1, min($durationDays, 6)) as $day) {
                $tour->itineraries()->create([
                    'destination_id' => $destination->id,
                    'day_number' => $day,
                    'area' => 'Day '.$day.': through the '.$areas[($day + $i) % count($areas)],
                    'transportation' => $transportModes[($day + $i) % count($transportModes)],
                    'time' => (2 + $day % 5).'-'.(4 + $day % 5).' hrs',
                    'detail_itinerary' => 'Set out after breakfast and make your way through the '.$areas[($day + $i) % count($areas)]
                        .', stopping for lunch along the way before reaching the overnight stop in the afternoon.',
                    'meals' => $mealPlans[$day % count($mealPlans)],
                    'altitude' => $isTourCategory ? null : (2000 + $day * 300).'m',
                    'distance_km' => 8 + $day * 2,
                ]);
            }

            $tour->costDetails()->createMany([
                ['type' => 'include', 'detail_text' => 'Airport transfers', 'sort_order' => 1],
                ['type' => 'include', 'detail_text' => 'Accommodation as per itinerary', 'sort_order' => 2],
                ['type' => 'include', 'detail_text' => 'Licensed guide', 'sort_order' => 3],
                ['type' => 'include', 'detail_text' => 'All applicable permits', 'sort_order' => 4],
                ['type' => 'exclude', 'detail_text' => 'International flights', 'sort_order' => 1],
                ['type' => 'exclude', 'detail_text' => 'Travel insurance', 'sort_order' => 2],
            ]);

            $tour->faqs()->createMany([
                ['question' => 'Is airport pickup included?', 'answer' => 'Yes, airport pickup and drop-off are included for all group sizes.', 'sort_order' => 1],
                ['question' => 'What is the group size?', 'answer' => 'Between 1 and 12 travelers per departure.', 'sort_order' => 2],
            ]);

            $tour->departures()->createMany([
                [
                    'departure_date' => now()->addMonths(1 + $i % 4)->addDays(5),
                    'return_date' => now()->addMonths(1 + $i % 4)->addDays(5 + $durationDays),
                    'available_seats' => 12, 'booked_seats' => $i % 8, 'status' => 'open',
                ],
                [
                    'departure_date' => now()->addMonths(2 + $i % 4)->addDays(10),
                    'return_date' => now()->addMonths(2 + $i % 4)->addDays(10 + $durationDays),
                    'available_seats' => 12, 'booked_seats' => 12, 'status' => 'full',
                ],
            ]);

            $tour->seasonalPricing()->create([
                'season_name' => 'Peak Season',
                'start_date' => now()->month(9)->startOfMonth(),
                'end_date' => now()->month(11)->endOfMonth(),
                'price' => round($basePrice * 1.1),
            ]);

            $tour->pricingTiers()->createMany([
                ['tier_type' => 'group', 'min_pax' => 1, 'max_pax' => 2, 'price_per_person' => round($basePrice * 1.15)],
                ['tier_type' => 'group', 'min_pax' => 3, 'max_pax' => 5, 'price_per_person' => $basePrice],
                ['tier_type' => 'group', 'min_pax' => 6, 'max_pax' => null, 'price_per_person' => round($basePrice * 0.9)],
                ['tier_type' => 'private', 'min_pax' => 1, 'max_pax' => 1, 'price_per_person' => round($basePrice * 1.5)],
            ]);

            $ratings = [5, 4, 5, 3, 4];
            foreach ($ratings as $rIdx => $rating) {
                $pool = $i * 5 + $rIdx;
                $tour->reviews()->create([
                    'reviewer_name' => self::REVIEWER_NAMES[$pool % count(self::REVIEWER_NAMES)],
                    'reviewer_country' => self::REVIEWER_COUNTRIES[$pool % count(self::REVIEWER_COUNTRIES)],
                    'rating' => $rating,
                    'review_text' => self::REVIEW_TEXTS[$pool % count(self::REVIEW_TEXTS)],
                    'is_approved' => $rIdx !== 4,
                    'user_id' => $rIdx % 2 === 0 ? $customers[$pool % $customers->count()]->id : null,
                    'created_at' => now()->subDays($pool * 3 + 1),
                ]);
            }

            foreach (range(0, 2) as $bIdx) {
                $status = $bookingStatuses[($i + $bIdx) % count($bookingStatuses)];
                $paymentStatus = match ($status) {
                    'completed' => 'paid',
                    'confirmed' => $bIdx % 2 === 0 ? 'paid' : 'partial',
                    'cancelled' => 'refunded',
                    default => 'unpaid',
                };
                $useGuest = $bIdx === 2;
                $customer = $customers[($i * 3 + $bIdx) % $customers->count()];
                $numAdults = 1 + ($bIdx % 3);
                $subtotal = $basePrice * $numAdults;
                $createdAt = now()->subDays(($i * 3 + $bIdx) * 2 + 3);

                $booking = Booking::create([
                    'booking_ref' => 'PRV-T'.$tour->id.'-'.$bIdx,
                    'tour_id' => $tour->id,
                    'user_id' => $useGuest ? null : $customer->id,
                    'guest_name' => $useGuest ? self::REVIEWER_NAMES[($i + $bIdx) % count(self::REVIEWER_NAMES)] : null,
                    'guest_email' => $useGuest ? 'guest'.$i.$bIdx.'@example.test' : null,
                    'guest_phone' => $useGuest ? '9800000'.str_pad((string) $i, 3, '0', STR_PAD_LEFT) : null,
                    'booking_type' => $tour->booking_mode === 'inquiry' ? 'inquiry' : 'instant',
                    'num_adults' => $numAdults,
                    'num_children' => $bIdx === 1 ? 1 : 0,
                    'subtotal' => $subtotal,
                    'discount_amount' => 0,
                    'total_amount' => $subtotal,
                    'booking_status' => $status,
                    'payment_status' => $paymentStatus,
                    'cancellation_reason' => $status === 'cancelled' ? 'Change of travel plans.' : null,
                    'cancelled_at' => $status === 'cancelled' ? $createdAt->copy()->addDays(2) : null,
                    'source' => 'website',
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt->copy()->addDay(),
                ]);

                $booking->travelers()->create([
                    'full_name' => $useGuest ? $booking->guest_name : $customer->name,
                    'nationality' => self::REVIEWER_COUNTRIES[$bIdx % count(self::REVIEWER_COUNTRIES)],
                    'is_lead_traveler' => true,
                ]);

                $booking->statusLogs()->create([
                    'from_status' => null, 'to_status' => 'pending',
                    'note' => 'Booking submitted from website.', 'created_at' => $createdAt,
                ]);

                if ($status !== 'pending') {
                    $booking->statusLogs()->create([
                        'from_status' => 'pending', 'to_status' => $status,
                        'changed_by' => $admin?->id, 'note' => 'Status updated by admin.',
                        'created_at' => $booking->updated_at,
                    ]);
                }

                if (in_array($paymentStatus, ['paid', 'partial'], true)) {
                    $booking->payments()->create([
                        'amount' => $paymentStatus === 'paid' ? $subtotal : round($subtotal / 2),
                        'payment_method' => self::PAYMENT_METHODS[$bIdx % count(self::PAYMENT_METHODS)],
                        'status' => 'success',
                        'paid_at' => $createdAt,
                        'created_at' => $createdAt,
                    ]);
                }
            }
        }

        return $tours;
    }

    private function seedVehicles(Collection $destinations, Collection $customers, ?User $admin): void
    {
        $vehicleTypes = VehicleType::all()->keyBy('name');
        $bookingStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];

        $vehicles = [
            ['name' => 'Honda City', 'type' => 'Sedan', 'capacity' => 4, 'transmission' => 'automatic', 'price' => 40],
            ['name' => 'Toyota Vios', 'type' => 'Sedan', 'capacity' => 4, 'transmission' => 'automatic', 'price' => 42],
            ['name' => 'Suzuki Swift', 'type' => 'Sedan', 'capacity' => 4, 'transmission' => 'manual', 'price' => 35],
            ['name' => 'Hyundai Creta', 'type' => 'SUV', 'capacity' => 5, 'transmission' => 'automatic', 'price' => 65],
            ['name' => 'Mahindra Scorpio', 'type' => 'SUV', 'capacity' => 6, 'transmission' => 'manual', 'price' => 70],
            ['name' => 'Toyota Fortuner', 'type' => 'SUV', 'capacity' => 6, 'transmission' => 'automatic', 'price' => 95],
            ['name' => 'Ford Everest', 'type' => 'SUV', 'capacity' => 6, 'transmission' => 'automatic', 'price' => 88],
            ['name' => 'Toyota Hiace Deluxe', 'type' => 'Van', 'capacity' => 12, 'transmission' => 'manual', 'price' => 115],
            ['name' => 'Nissan Urvan', 'type' => 'Van', 'capacity' => 12, 'transmission' => 'manual', 'price' => 108],
            ['name' => 'Kia Grand Carnival', 'type' => 'Van', 'capacity' => 8, 'transmission' => 'automatic', 'price' => 98],
            ['name' => 'Mercedes Sprinter', 'type' => 'Van', 'capacity' => 14, 'transmission' => 'automatic', 'price' => 140],
            ['name' => 'Mini Coach 20-Seater', 'type' => 'Bus', 'capacity' => 20, 'transmission' => 'manual', 'price' => 180],
            ['name' => 'Tourist Deluxe Coach', 'type' => 'Bus', 'capacity' => 32, 'transmission' => 'manual', 'price' => 230],
            ['name' => 'Volvo Sightseeing Bus', 'type' => 'Bus', 'capacity' => 40, 'transmission' => 'automatic', 'price' => 280],
            ['name' => 'Scania Highway Coach', 'type' => 'Bus', 'capacity' => 45, 'transmission' => 'automatic', 'price' => 300],
            ['name' => 'BMW 5 Series', 'type' => 'Sedan', 'capacity' => 4, 'transmission' => 'automatic', 'price' => 85],
        ];

        foreach ($vehicles as $i => $data) {
            $type = $vehicleTypes->get($data['type']) ?? $vehicleTypes->first();
            $destination = $destinations[$i % $destinations->count()];

            $vehicle = Vehicle::firstOrCreate(
                ['slug' => Str::slug($data['name'])],
                [
                    'vehicle_type_id' => $type?->id,
                    'destination_id' => $destination->id,
                    'name' => $data['name'],
                    'short_description' => "Reliable {$data['type']} for transfers and day trips around {$destination->name}.",
                    'description' => "The {$data['name']} seats up to {$data['capacity']} passengers and comes with an experienced driver "
                        .'familiar with local roads and conditions. Ideal for airport transfers, city tours, or as an add-on to a multi-day trip.',
                    'capacity' => $data['capacity'],
                    'transmission' => $data['transmission'],
                    'price_per_day' => $data['price'],
                    'is_featured' => $i % 5 === 0,
                    'status' => $i % 9 !== 8,
                ]
            );

            if (! $vehicle->wasRecentlyCreated) {
                continue;
            }

            foreach (range(0, 2) as $bIdx) {
                $status = $bookingStatuses[($i + $bIdx) % count($bookingStatuses)];
                $paymentStatus = match ($status) {
                    'completed' => 'paid',
                    'confirmed' => $bIdx % 2 === 0 ? 'paid' : 'partial',
                    'cancelled' => 'refunded',
                    default => 'unpaid',
                };
                $useGuest = $bIdx === 2;
                $customer = $customers[($i * 3 + $bIdx) % $customers->count()];
                $days = 2 + $bIdx;
                $totalAmount = $data['price'] * $days;
                $createdAt = now()->subDays(($i * 3 + $bIdx) * 2 + 2);

                $booking = VehicleBooking::create([
                    'booking_ref' => 'PRV-V'.$vehicle->id.'-'.$bIdx,
                    'vehicle_id' => $vehicle->id,
                    'user_id' => $useGuest ? null : $customer->id,
                    'guest_name' => $useGuest ? self::REVIEWER_NAMES[($i + $bIdx) % count(self::REVIEWER_NAMES)] : null,
                    'guest_email' => $useGuest ? 'vguest'.$i.$bIdx.'@example.test' : null,
                    'guest_phone' => $useGuest ? '9811111'.str_pad((string) $i, 3, '0', STR_PAD_LEFT) : null,
                    'pickup_date' => now()->addDays(5 + $bIdx * 3),
                    'return_date' => now()->addDays(5 + $bIdx * 3 + $days),
                    'pickup_location' => 'Tribhuvan International Airport',
                    'drop_location' => $destination->name.' city center',
                    'num_passengers' => min($data['capacity'], 1 + $bIdx),
                    'total_amount' => $totalAmount,
                    'special_requests' => $bIdx === 0 ? 'Please arrange an English-speaking driver.' : null,
                    'booking_status' => $status,
                    'payment_status' => $paymentStatus,
                    'cancellation_reason' => $status === 'cancelled' ? 'Trip postponed.' : null,
                    'cancelled_at' => $status === 'cancelled' ? $createdAt->copy()->addDays(2) : null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt->copy()->addDay(),
                ]);

                $booking->statusLogs()->create([
                    'from_status' => null, 'to_status' => 'pending',
                    'note' => 'Booking submitted from website.', 'created_at' => $createdAt,
                ]);

                if ($status !== 'pending') {
                    $booking->statusLogs()->create([
                        'from_status' => 'pending', 'to_status' => $status,
                        'changed_by' => $admin?->id, 'note' => 'Status updated by admin.',
                        'created_at' => $booking->updated_at,
                    ]);
                }

                if (in_array($paymentStatus, ['paid', 'partial'], true)) {
                    $booking->payments()->create([
                        'amount' => $paymentStatus === 'paid' ? $totalAmount : round($totalAmount / 2),
                        'payment_method' => self::PAYMENT_METHODS[$bIdx % count(self::PAYMENT_METHODS)],
                        'status' => 'success',
                        'paid_at' => $createdAt,
                        'created_at' => $createdAt,
                    ]);
                }
            }
        }
    }

    private function seedInquiries(Collection $tours, ?User $admin): void
    {
        $subjects = [
            'Group discount question', 'Custom itinerary request', 'Trip difficulty question',
            'Payment method query', 'Visa assistance needed', 'Best season to travel',
            'Solo traveler question', 'Gear rental inquiry', 'Airport pickup timing',
            'Vehicle rental availability',
        ];
        $statuses = ['new', 'responded', 'closed'];

        foreach (range(1, 20) as $i) {
            $status = $statuses[$i % 3];

            Inquiry::firstOrCreate(
                ['email' => "inquiry{$i}@example.test", 'subject' => $subjects[$i % count($subjects)]],
                [
                    'tour_id' => $i % 4 === 0 ? null : $tours[$i % $tours->count()]->id,
                    'name' => self::REVIEWER_NAMES[$i % count(self::REVIEWER_NAMES)],
                    'phone' => '9800'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                    'message' => 'Hi, I had a question about this before booking — could someone from the team get back to me with more details?',
                    'response_message' => $status !== 'new' ? 'Thanks for reaching out — happy to help, here are the details you asked about.' : null,
                    'status' => $status,
                    'responded_by' => $status !== 'new' ? $admin?->id : null,
                    'responded_at' => $status !== 'new' ? now()->subDays($i) : null,
                    'created_at' => now()->subDays($i + 2),
                ]
            );
        }
    }

    private function seedCoupons(Collection $tours, Collection $trekCategories): void
    {
        $coupons = [
            ['code' => 'WELCOME10', 'type' => 'percentage', 'value' => 10, 'min_booking_amount' => null, 'max_discount_amount' => null, 'usage_limit' => 100, 'used_count' => 12, 'valid_from' => now()->subMonths(2), 'valid_until' => now()->addMonths(4), 'status' => true, 'scope' => 'all'],
            ['code' => 'SAVE50', 'type' => 'fixed', 'value' => 50, 'min_booking_amount' => 500, 'max_discount_amount' => null, 'usage_limit' => 50, 'used_count' => 50, 'valid_from' => now()->subMonths(3), 'valid_until' => now()->subDays(5), 'status' => true, 'scope' => 'all'],
            ['code' => 'TREKKING15', 'type' => 'percentage', 'value' => 15, 'min_booking_amount' => null, 'max_discount_amount' => 200, 'usage_limit' => null, 'used_count' => 3, 'valid_from' => now()->subMonth(), 'valid_until' => now()->addMonths(6), 'status' => true, 'scope' => 'category'],
            ['code' => 'PREVIEWSPECIAL', 'type' => 'fixed', 'value' => 100, 'min_booking_amount' => null, 'max_discount_amount' => null, 'usage_limit' => 10, 'used_count' => 2, 'valid_from' => now()->subWeek(), 'valid_until' => now()->addMonths(2), 'status' => true, 'scope' => 'tour'],
            ['code' => 'OFFSEASON', 'type' => 'percentage', 'value' => 20, 'min_booking_amount' => null, 'max_discount_amount' => null, 'usage_limit' => null, 'used_count' => 0, 'valid_from' => null, 'valid_until' => null, 'status' => false, 'scope' => 'all'],
            ['code' => 'FLASH25', 'type' => 'fixed', 'value' => 25, 'min_booking_amount' => null, 'max_discount_amount' => null, 'usage_limit' => 200, 'used_count' => 180, 'valid_from' => now()->subDays(10), 'valid_until' => now()->addDays(20), 'status' => true, 'scope' => 'all'],
        ];

        foreach ($coupons as $data) {
            $scope = $data['scope'];
            unset($data['scope']);

            $coupon = Coupon::firstOrCreate(['code' => $data['code']], $data);

            if (! $coupon->wasRecentlyCreated) {
                continue;
            }

            if ($scope === 'tour') {
                $coupon->tours()->sync([$tours->first()->id]);
            } elseif ($scope === 'category') {
                $coupon->categories()->sync([$trekCategories->first()->id]);
            }
        }
    }

    private function seedBlog(?User $admin): void
    {
        $categories = collect(['Trekking Tips', 'Travel Guides', 'Culture & Festivals', 'Gear & Packing'])
            ->mapWithKeys(fn ($name) => [$name => BlogCategory::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])])
            ->values();

        $titles = [
            'Best Time to Trek Annapurna Circuit', 'Packing List for High-Altitude Trekking',
            'A First-Timer\'s Guide to Trekking Permits in Nepal', 'Understanding Altitude Sickness and Acclimatization',
            'Top 5 Teahouses Along the Everest Trail', 'Trekking Nepal on a Budget',
            'What to Expect on Your First Himalayan Trek', 'Festivals to Experience During Your Trek',
            'Choosing Between a Guided and Independent Trek', 'How to Train for a Multi-Day Trek',
            'Solo Female Trekking in Nepal: A Practical Guide', 'The Best Cameras and Gear for Trekking Photography',
            'Local Cuisine to Try on the Trail', 'Monsoon Trekking: Is It Worth It?',
            'A Guide to Tipping Guides and Porters', 'Trekking with Kids: What Parents Should Know',
            'Sustainable Trekking: Leave No Trace in the Himalayas', 'Renting vs Buying Trekking Gear in Kathmandu',
        ];

        foreach ($titles as $i => $title) {
            BlogPost::firstOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'author_id' => $admin?->id,
                    'blog_category_id' => $categories[$i % $categories->count()]->id,
                    'title' => $title,
                    'excerpt' => 'A practical, no-nonsense look at '.strtolower($title).' — what actually matters and what you can skip.',
                    'content' => '<p>'.$title.' is one of the most common questions we get from first-time trekkers.</p>'
                        .'<p>In this guide, we break down what to prepare, what to expect, and the small details that make the biggest difference on the trail.</p>'
                        .'<p>As always, talk to your guide before the trip — every route and season has its own quirks.</p>',
                    'status' => $i % 9 === 8 ? 'draft' : 'published',
                    'published_at' => now()->subDays($i * 4 + 1),
                ]
            );
        }
    }

    private function seedGallery(Collection $tours): void
    {
        $categories = collect(['Mountains', 'Culture', 'Wildlife', 'Food', 'Team'])
            ->mapWithKeys(fn ($name, $i) => [$name => GalleryCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'sort_order' => $i, 'status' => true]
            )])
            ->values();

        foreach (range(1, 18) as $i) {
            $category = $categories[$i % $categories->count()];

            GalleryItem::firstOrCreate(
                ['caption' => "Preview Gallery Photo {$i}"],
                [
                    'gallery_category_id' => $category->id,
                    'tour_id' => $i % 3 === 0 ? $tours[$i % $tours->count()]->id : null,
                    'media_type' => 'image',
                    'is_featured' => $i % 6 === 0,
                    'sort_order' => $i,
                    'created_at' => now()->subDays($i),
                ]
            );
        }
    }

    private function seedNewsletter(): void
    {
        foreach (range(1, 25) as $i) {
            NewsletterSubscriber::firstOrCreate(
                ['email' => "subscriber{$i}@example.test"],
                ['subscribed_at' => now()->subDays($i * 3)]
            );
        }
    }

    private function seedWishlist(Collection $customers, Collection $tours): void
    {
        foreach ($customers->take(5) as $i => $customer) {
            Wishlist::firstOrCreate(
                ['user_id' => $customer->id, 'tour_id' => $tours[$i % $tours->count()]->id],
                ['created_at' => now()->subDays($i)]
            );
        }
    }

    private function seedExtraFaqs(): void
    {
        $extra = [
            'How far in advance should I book?' => 'We recommend booking at least 4-6 weeks before your preferred departure date.',
            'Can I customize the itinerary?' => 'Yes, most itineraries can be adjusted — mention it in the special requests field at booking.',
            'What happens if the weather affects my trip?' => 'Guides may adjust the daily plan for safety; the overall itinerary rarely needs to change.',
            'Do you offer travel insurance?' => 'We don\'t sell insurance directly, but we can recommend providers that cover high-altitude trekking.',
            'Is airport pickup included for vehicle rentals?' => 'Yes, pickup location can be set to the airport when you book a vehicle.',
            'Can I pay in installments?' => 'Yes — a deposit secures your booking, with the remainder due before departure.',
            'What if I need to cancel?' => 'Cancellation terms depend on how close to departure you cancel — see your booking confirmation for details.',
            'Do guides speak English?' => 'All our guides are fluent in English in addition to Nepali and often other local languages.',
        ];

        $entries = array_map(null, array_keys($extra), array_values($extra));

        foreach (FaqCategory::all() as $catIndex => $category) {
            foreach (array_slice($entries, ($catIndex * 2) % count($entries), 2) as $sortOffset => [$question, $answer]) {
                Faq::firstOrCreate(
                    ['faq_category_id' => $category->id, 'question' => $question],
                    ['answer' => $answer, 'sort_order' => 10 + $sortOffset, 'status' => true]
                );
            }
        }
    }
}
