import Foundation

struct SpaceFact: Identifiable, Hashable {
    let id: Int
    let title: String
    let summary: String
    let detail: String
    let sourceName: String
    let sourceURL: URL
    let symbol: String
}

struct Horoscope: Identifiable, Hashable {
    let sign: ZodiacSign
    let reading: String
    let mood: String
    var id: String { sign.rawValue }
}

struct TVEpisode: Identifiable, Hashable {
    let id: Int
    let episode: Int
    let title: String
    let world: String
    let durationSeconds: Int
    let videoURL: URL?
    let narrationScript: String
    let slides: [ChibiSlide]
    let sources: [NASASource]
}

struct ChibiSlide: Identifiable, Hashable {
    let id: Int
    let num: Int
    let title: String
    let imageURL: URL
    let copy: String
}

struct NASASource: Identifiable, Hashable {
    let id: String
    let title: String
    let url: URL
}

enum ZodiacSign: String, CaseIterable, Identifiable {
    case aries = "Aries", taurus = "Taurus", gemini = "Gemini", cancer = "Cancer"
    case leo = "Leo", virgo = "Virgo", libra = "Libra", scorpio = "Scorpio"
    case sagittarius = "Sagittarius", capricorn = "Capricorn", aquarius = "Aquarius", pisces = "Pisces"

    var id: String { rawValue }

    var symbol: String {
        switch self {
        case .aries: "♈︎"; case .taurus: "♉︎"; case .gemini: "♊︎"; case .cancer: "♋︎"
        case .leo: "♌︎"; case .virgo: "♍︎"; case .libra: "♎︎"; case .scorpio: "♏︎"
        case .sagittarius: "♐︎"; case .capricorn: "♑︎"; case .aquarius: "♒︎"; case .pisces: "♓︎"
        }
    }

    var dates: String {
        switch self {
        case .aries: "Mar 21–Apr 19"; case .taurus: "Apr 20–May 20"; case .gemini: "May 21–Jun 20"
        case .cancer: "Jun 21–Jul 22"; case .leo: "Jul 23–Aug 22"; case .virgo: "Aug 23–Sep 22"
        case .libra: "Sep 23–Oct 22"; case .scorpio: "Oct 23–Nov 21"; case .sagittarius: "Nov 22–Dec 21"
        case .capricorn: "Dec 22–Jan 19"; case .aquarius: "Jan 20–Feb 18"; case .pisces: "Feb 19–Mar 20"
        }
    }
}

enum SampleContent {
    static let facts = [
        SpaceFact(id: 4, title: "Mars sunsets glow blue", summary: "Fine dust makes the sky near the setting Sun appear blue.", detail: "Martian dust scatters red light across the sky but lets more blue light travel toward an observer near the Sun. The result reverses the familiar colors of many sunsets on Earth.", sourceName: "NASA Science", sourceURL: URL(string: "https://science.nasa.gov/mars/")!, symbol: "sun.horizon.fill"),
        SpaceFact(id: 5, title: "A day on Venus outlasts its year", summary: "Venus turns so slowly that one rotation takes longer than one orbit.", detail: "Venus needs about 243 Earth days to rotate once, yet it completes an orbit around the Sun in about 225 Earth days.", sourceName: "NASA Science", sourceURL: URL(string: "https://science.nasa.gov/venus/facts/")!, symbol: "sparkles"),
        SpaceFact(id: 6, title: "Neutron stars are astonishingly dense", summary: "A teaspoon of neutron-star material would weigh billions of tons on Earth.", detail: "When a massive star collapses, matter can be compressed into a sphere roughly the size of a city while retaining more mass than the Sun.", sourceName: "NASA Science", sourceURL: URL(string: "https://science.nasa.gov/universe/neutron-stars/")!, symbol: "circle.hexagongrid.fill")
    ]

    static let readings: [ZodiacSign: String] = Dictionary(uniqueKeysWithValues: ZodiacSign.allCases.enumerated().map { index, sign in
        let messages = [
            "Choose one clear priority today. A smaller promise kept will carry more energy than a long list left unfinished.",
            "A patient conversation can reveal the detail you were missing. Listen once more before deciding what comes next.",
            "Your curiosity is useful today. Follow the question that feels alive, then give yourself time to shape the answer.",
            "Protect a quiet pocket of time. What first looks like a pause may become the reset that brings your direction back."
        ]
        return (sign, messages[index % messages.count])
    })

    static let moods = ["Focused", "Grounded", "Curious", "Restorative"]

    private static let baseURL = "https://beyondimagination.co.technology/beyond-space"

    private static func slide(_ num: Int, _ file: String, _ title: String, _ copy: String) -> ChibiSlide {
        ChibiSlide(
            id: num,
            num: num,
            title: title,
            imageURL: URL(string: "\(baseURL)/assets/img/daily-facts/imported/\(file)")!,
            copy: copy
        )
    }

    static let tvEpisodes: [TVEpisode] = [
        TVEpisode(
            id: 1,
            episode: 1,
            title: "Pluto: The Heart of the Kuiper Belt",
            world: "Pluto",
            durationSeconds: 60,
            videoURL: URL(string: "\(baseURL)/production/BeyondSpaceTV_Pluto_Episode_01_60sec_square.mp4"),
            narrationScript: "Pluto is still a dwarf planet orbiting the Sun every 248 Earth years. Smaller than Earth's Moon, it features five moon companions orbiting a shared barycenter, and a massive bright heart called Tombaugh Regio formed of nitrogen, methane, and carbon monoxide ice.",
            slides: [
                slide(1, "01-pluto-cover.jpg", "Pluto is still there!", "A five-card illustrated lesson about Pluto, its heart, size, orbit, and moons."),
                slide(2, "02-pluto-heart.jpg", "Pluto has a big heart", "Tombaugh Regio is a bright region shaped by frozen nitrogen and methane ice."),
                slide(3, "03-pluto-size.jpg", "Smaller than the Moon", "Pluto is a dwarf planet smaller than Earth's Moon."),
                slide(4, "04-pluto-orbit.jpg", "The slowest orbit", "One trip around the Sun takes Pluto about 248 Earth years."),
                slide(5, "05-pluto-moons.jpg", "Five moon friends", "Pluto and Charon orbit as a binary pair, alongside Styx, Nix, Kerberos, and Hydra.")
            ],
            sources: [
                NASASource(id: "pluto-facts", title: "Pluto Facts — NASA Science", url: URL(string: "https://science.nasa.gov/dwarf-planets/pluto/facts/")!),
                NASASource(id: "pluto-moons", title: "Pluto Moons — NASA Science", url: URL(string: "https://science.nasa.gov/dwarf-planets/pluto/moons/")!)
            ]
        ),
        TVEpisode(
            id: 2,
            episode: 2,
            title: "55 Cancri e: Diamond World Hypothesis",
            world: "55 Cancri e",
            durationSeconds: 60,
            videoURL: nil,
            narrationScript: "55 Cancri e is a scorching super-Earth exoplanet orbiting its star in only 18 hours. While pop-culture calls it the diamond planet due to hypothesized carbon-rich mantle pressures, NASA's James Webb Space Telescope continues to inspect its true atmosphere and fiery lava surface.",
            slides: [
                slide(6, "06-diamond-rain.jpg", "A diamond-rain world?", "A hot super-Earth whose carbon-rich interior remains a scientific hypothesis, not a confirmed diamond world."),
                slide(7, "07-diamond-planet.jpg", "There's a planet made of diamonds?", "Meet the illustrated diamond planet story, framed with the evidence and uncertainty."),
                slide(8, "08-diamond-value.jpg", "Space wealth story", "A playful comparison card about the imagined value of a diamond-rich planet."),
                slide(9, "09-diamond-core.jpg", "Inside 55 Cancri e", "A visual cross-section of the carbon-rich super-Earth concept.")
            ],
            sources: [
                NASASource(id: "55-cnc-e", title: "55 Cancri e — NASA Exoplanet Exploration", url: URL(string: "https://exoplanets.nasa.gov/eyes-on-exoplanets/#/planet/55_Cnc_e/")!),
                NASASource(id: "webb-55-cnc-e", title: "Webb Finds Evidence of Atmosphere — NASA", url: URL(string: "https://science.nasa.gov/missions/webb/webb-finds-evidence-of-atmospheric-gases-on-super-earth-55-cancri-e/")!)
            ]
        ),
        TVEpisode(
            id: 3,
            episode: 3,
            title: "Venus: Hellish Twin of Earth",
            world: "Venus",
            durationSeconds: 60,
            videoURL: nil,
            narrationScript: "Venus is Earth's planetary twin in size, but a runaway greenhouse effect has turned it into the hottest planet in the Solar System at 465 degrees Celsius. Its surface pressure is 92 times Earth's, and it rotates backward so slowly that its day is longer than its year.",
            slides: [
                slide(10, "10-venus-cover.jpg", "Venus is hell", "A fiery introduction to Venus: extreme heat, crushing pressure, and corrosive clouds."),
                slide(11, "11-venus-pressure.jpg", "You would be crushed instantly", "Venus has surface pressure around 92 times Earth's, with a dense carbon-dioxide atmosphere."),
                slide(12, "12-venus-earth-twin.jpg", "Earth's twin?", "Venus is close to Earth in size, but a runaway greenhouse effect makes the two worlds radically different."),
                slide(13, "13-venus-day-year.jpg", "A day longer than its year", "Venus rotates very slowly and backward compared with most planets.")
            ],
            sources: [
                NASASource(id: "venus-facts", title: "Venus Facts — NASA Science", url: URL(string: "https://science.nasa.gov/venus/facts/")!),
                NASASource(id: "venus-atmosphere", title: "Venus Atmosphere — NASA", url: URL(string: "https://science.nasa.gov/venus/atmosphere/")!)
            ]
        ),
        TVEpisode(
            id: 4,
            episode: 4,
            title: "Mars: The Rusty Desert & Giant Volcano",
            world: "Mars",
            durationSeconds: 60,
            videoURL: nil,
            narrationScript: "Mars is famous as the Red Planet because iron minerals in its rocks oxidized into rust dust blown across its freezing desert. It is home to Olympus Mons, the largest volcano in the Solar System, towering 21 kilometers high, and two tiny potato-shaped captured moons.",
            slides: [
                slide(14, "14-mars-cover.jpg", "Mars is the Red Planet", "Iron-bearing dust and rock oxidize, giving Mars its distinctive rusty colour."),
                slide(15, "15-mars-rust.jpg", "It is red because of rust", "Iron plus oxygen produces iron oxides that spread through Martian dust."),
                slide(16, "16-mars-volcano.jpg", "Home to the biggest volcano", "Olympus Mons is a giant shield volcano, built by many layers of lava."),
                slide(17, "17-mars-freezing.jpg", "You can't breathe there", "Mars has a very thin atmosphere, freezing temperatures, and planet-wide dust storms."),
                slide(18, "18-earth-mars-moons.jpg", "Two tiny moons", "Phobos and Deimos are small, irregular moons that orbit Mars.")
            ],
            sources: [
                NASASource(id: "mars-facts", title: "Mars Exploration — NASA Science", url: URL(string: "https://science.nasa.gov/mars/")!),
                NASASource(id: "olympus-mons", title: "Olympus Mons — NASA Mars", url: URL(string: "https://mars.nasa.gov/gallery/atlas/olympus-mons.html")!)
            ]
        ),
        TVEpisode(
            id: 5,
            episode: 5,
            title: "Uranus: The Sideways Ice Giant",
            world: "Uranus",
            durationSeconds: 60,
            videoURL: nil,
            narrationScript: "Uranus spins on its side with an axial tilt of nearly 98 degrees, rolling through space following a cataclysmic protoplanetary collision long ago. It holds the record for the coldest recorded atmosphere in the Solar System at minus 224 degrees Celsius, surrounded by 13 faint rings.",
            slides: [
                slide(19, "19-new-1.jpg", "Uranus spins sideways", "Its extreme axial tilt makes Uranus one of the most distinctive worlds in the Solar System."),
                slide(20, "20-new-2.jpg", "Why is it tilted?", "A giant impact is one leading explanation for Uranus's unusual tilt."),
                slide(21, "21-new-3.jpg", "The coldest planet", "Uranus has an icy atmosphere and can reach extremely low temperatures."),
                slide(22, "22-new-4.jpg", "A hostile frozen world", "No breathable air, extreme cold, and crushing pressure make Uranus uninhabitable."),
                slide(23, "23-new-5.jpg", "Faint rings and many moons", "Uranus has a faint ring system and a family of major moons.")
            ],
            sources: [
                NASASource(id: "uranus-facts", title: "Uranus Facts — NASA Science", url: URL(string: "https://science.nasa.gov/uranus/facts/")!),
                NASASource(id: "uranus-moons", title: "Uranus Moons & Rings — NASA", url: URL(string: "https://science.nasa.gov/uranus/moons/")!)
            ]
        ),
        TVEpisode(
            id: 6,
            episode: 6,
            title: "Jupiter: King of the Solar System",
            world: "Jupiter",
            durationSeconds: 60,
            videoURL: nil,
            narrationScript: "Jupiter is a gas giant with more than double the mass of every other planet combined. Spinning once every 10 hours, it features the Great Red Spot storm, crushing liquid metallic hydrogen depths, and 95 moons including volcanic Io and icy ocean Europa.",
            slides: [
                slide(24, "24-new-6.jpg", "Jupiter is the king", "The largest planet is a gas giant with a fast day and no solid surface to stand on."),
                slide(25, "25-new-7.jpg", "Bigger than the other planets", "Jupiter's diameter and mass dwarf the rocky worlds of the inner Solar System."),
                slide(26, "26-new-8.jpg", "A storm bigger than Earth", "The Great Red Spot is a long-lived storm system, though its size changes over time."),
                slide(27, "27-new-9.jpg", "You can't land on Jupiter", "Jupiter is made mostly of hydrogen and helium, with pressure rising dramatically with depth."),
                slide(28, "28-new-10.jpg", "A huge moon family", "Jupiter's moons include the four Galilean moons: Io, Europa, Ganymede, and Callisto.")
            ],
            sources: [
                NASASource(id: "jupiter-facts", title: "Jupiter Overview — NASA Science", url: URL(string: "https://science.nasa.gov/jupiter/")!),
                NASASource(id: "galilean-moons", title: "Galilean Moons — NASA Science", url: URL(string: "https://science.nasa.gov/jupiter/moons/")!)
            ]
        ),
        TVEpisode(
            id: 7,
            episode: 7,
            title: "Saturn: Cosmic Jewel & Disappearing Rings",
            world: "Saturn",
            durationSeconds: 60,
            videoURL: nil,
            narrationScript: "Saturn's rings are made of pure water ice, spanning thousands of kilometers but averaging only 10 meters thick. Cassini confirmed that ring rain is draining them into the planet, and that Saturn's moons Titan and Enceladus harbor thick atmospheres and global subsurface oceans.",
            slides: [
                slide(29, "29-new-1.jpg", "Ice and rock rings", "Saturn's rings are mostly ice with rocky and dusty material mixed in."),
                slide(30, "30-new-2.jpg", "Ring rain", "Tiny ring particles can drift into Saturn's atmosphere in a process called ring rain."),
                slide(31, "31-new-3.jpg", "A lucky time to see them", "Saturn's rings are temporary on cosmic timescales, making our era a beautiful one to observe them."),
                slide(32, "32-new-4.jpg", "You can see them now", "Saturn's rings are a spectacular target for backyard telescopes and space missions."),
                slide(33, "33-new-5.jpg", "Saturn is losing its rings", "Ring material slowly falls inward; the exact timescale is an active area of study."),
                slide(34, "34-new-6.jpg", "The most beautiful rings", "A friendly introduction to Saturn's icy ring system and why it stands out."),
                slide(35, "35-new-7.jpg", "Rings made of ice and rock", "The ring particles range from tiny grains to much larger chunks of water ice."),
                slide(36, "36-new-8.jpg", "Could Saturn float?", "Saturn's average density is less than water, though no ocean is large enough to hold it."),
                slide(37, "37-new-9.jpg", "A ringed world to explore", "Use the illustrated comparison as a launch point for the real Saturn imagery in the explorer."),
                slide(38, "38-new-10.jpg", "Moons with hidden oceans", "Titan and Enceladus show why Saturn's moon system is as exciting as its rings.")
            ],
            sources: [
                NASASource(id: "saturn-facts", title: "Saturn Overview — NASA Science", url: URL(string: "https://science.nasa.gov/saturn/facts/")!),
                NASASource(id: "cassini-legacy", title: "Cassini Mission Legacy — NASA", url: URL(string: "https://science.nasa.gov/mission/cassini/")!),
                NASASource(id: "ring-rain", title: "Ring Rain in Detail — NASA", url: URL(string: "https://science.nasa.gov/missions/cassini/ring-rain-in-detail/")!)
            ]
        )
    ]
}
