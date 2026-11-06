import Foundation

enum NameLibrary {
    static let all: [BabyName] = [
        .init(name: "Aaliyah", style: .girl, origin: "Arabic", meaning: "Exalted and noble", pronunciation: "ah-LEE-yah", vibe: ["Graceful", "Modern"], popularity: 86),
        .init(name: "Amara", style: .girl, origin: "Igbo", meaning: "Grace", pronunciation: "ah-MAR-ah", vibe: ["Global", "Gentle"], popularity: 72),
        .init(name: "Ari", style: .unisex, origin: "Hebrew", meaning: "Lion", pronunciation: "AR-ee", vibe: ["Short", "Bold"], popularity: 69),
        .init(name: "Aurora", style: .girl, origin: "Latin", meaning: "Dawn", pronunciation: "uh-ROAR-uh", vibe: ["Celestial", "Romantic"], popularity: 91),
        .init(name: "Caleb", style: .boy, origin: "Hebrew", meaning: "Faithful", pronunciation: "KAY-leb", vibe: ["Biblical", "Classic"], popularity: 82),
        .init(name: "Cassian", style: .boy, origin: "Latin", meaning: "Hollow", pronunciation: "CASH-un", vibe: ["Rare", "Literary"], popularity: 34),
        .init(name: "Celeste", style: .girl, origin: "Latin", meaning: "Heavenly", pronunciation: "seh-LEST", vibe: ["Celestial", "Elegant"], popularity: 53),
        .init(name: "Elio", style: .boy, origin: "Italian", meaning: "Sun", pronunciation: "EH-lee-oh", vibe: ["Bright", "Rare"], popularity: 42),
        .init(name: "Elodie", style: .girl, origin: "French", meaning: "Foreign riches", pronunciation: "EL-oh-dee", vibe: ["French", "Musical"], popularity: 38),
        .init(name: "Elsa", style: .girl, origin: "German", meaning: "Pledged to God", pronunciation: "EL-sah", vibe: ["Vintage", "Brave"], popularity: 48),
        .init(name: "Ezra", style: .unisex, origin: "Hebrew", meaning: "Helper", pronunciation: "EZ-rah", vibe: ["Biblical", "Gentle"], popularity: 93),
        .init(name: "Imani", style: .unisex, origin: "Swahili", meaning: "Faith", pronunciation: "ee-MAH-nee", vibe: ["Spiritual", "Global"], popularity: 45),
        .init(name: "Isla", style: .girl, origin: "Scottish", meaning: "Island", pronunciation: "EYE-lah", vibe: ["Nature", "Soft"], popularity: 96),
        .init(name: "Jude", style: .unisex, origin: "Latin", meaning: "Praised", pronunciation: "JOOD", vibe: ["Classic", "Cool"], popularity: 77),
        .init(name: "Kai", style: .unisex, origin: "Hawaiian", meaning: "Sea", pronunciation: "KYE", vibe: ["Nature", "Short"], popularity: 89),
        .init(name: "Levi", style: .boy, origin: "Hebrew", meaning: "Joined in harmony", pronunciation: "LEE-vye", vibe: ["Biblical", "Warm"], popularity: 97),
        .init(name: "Lina", style: .girl, origin: "Arabic", meaning: "Tender", pronunciation: "LEE-nah", vibe: ["Soft", "International"], popularity: 61),
        .init(name: "Luca", style: .unisex, origin: "Italian", meaning: "Bringer of light", pronunciation: "LOO-kah", vibe: ["Bright", "Modern"], popularity: 94),
        .init(name: "Luna", style: .girl, origin: "Latin", meaning: "Moon", pronunciation: "LOO-nah", vibe: ["Celestial", "Dreamy"], popularity: 98),
        .init(name: "Maeve", style: .girl, origin: "Irish", meaning: "She who intoxicates", pronunciation: "MAYV", vibe: ["Mythic", "Strong"], popularity: 84),
        .init(name: "Maelle", style: .girl, origin: "Breton", meaning: "Princess", pronunciation: "mah-EL", vibe: ["French", "Rare"], popularity: 31),
        .init(name: "Malia", style: .girl, origin: "Hawaiian", meaning: "Beloved", pronunciation: "mah-LEE-ah", vibe: ["Warm", "Global"], popularity: 58),
        .init(name: "Mika", style: .unisex, origin: "Japanese", meaning: "Beautiful fragrance", pronunciation: "MEE-kah", vibe: ["Modern", "Gentle"], popularity: 43),
        .init(name: "Milo", style: .boy, origin: "German", meaning: "Merciful", pronunciation: "MY-loh", vibe: ["Playful", "Vintage"], popularity: 88),
        .init(name: "Nadia", style: .girl, origin: "Slavic", meaning: "Hope", pronunciation: "NAH-dee-ah", vibe: ["Hopeful", "Classic"], popularity: 55),
        .init(name: "Noah", style: .unisex, origin: "Hebrew", meaning: "Rest and comfort", pronunciation: "NOH-ah", vibe: ["Biblical", "Peaceful"], popularity: 100),
        .init(name: "Nova", style: .unisex, origin: "Latin", meaning: "New", pronunciation: "NOH-vah", vibe: ["Celestial", "Bold"], popularity: 75),
        .init(name: "Orion", style: .boy, origin: "Greek", meaning: "Rising in the sky", pronunciation: "oh-RYE-un", vibe: ["Celestial", "Mythic"], popularity: 51),
        .init(name: "Sacha", style: .unisex, origin: "French", meaning: "Defender", pronunciation: "SAH-shah", vibe: ["French", "Artistic"], popularity: 36),
        .init(name: "Sage", style: .unisex, origin: "Latin", meaning: "Wise", pronunciation: "SAYJ", vibe: ["Nature", "Calm"], popularity: 79),
        .init(name: "Selah", style: .girl, origin: "Hebrew", meaning: "Pause and reflect", pronunciation: "SEE-lah", vibe: ["Biblical", "Peaceful"], popularity: 47),
        .init(name: "Sol", style: .unisex, origin: "Spanish", meaning: "Sun", pronunciation: "SOHL", vibe: ["Bright", "Short"], popularity: 28),
        .init(name: "Theo", style: .boy, origin: "Greek", meaning: "Gift of God", pronunciation: "THEE-oh", vibe: ["Classic", "Warm"], popularity: 92),
        .init(name: "Zaylen", style: .boy, origin: "Modern", meaning: "Calm strength", pronunciation: "ZAY-len", vibe: ["Modern", "Rare"], popularity: 25),
        .init(name: "Zuri", style: .girl, origin: "Swahili", meaning: "Beautiful", pronunciation: "ZOO-ree", vibe: ["Bright", "Global"], popularity: 67),
        // French & Francophone Heritage Collection
        .init(name: "Amélie", style: .girl, origin: "French", meaning: "Hardworking, beloved, and sweet", pronunciation: "ah-may-LEE", vibe: ["French", "Romantic"], popularity: 68),
        .init(name: "Antoine", style: .boy, origin: "French", meaning: "Priceless and highly praiseworthy", pronunciation: "ahn-TWAHN", vibe: ["French", "Classic"], popularity: 74),
        .init(name: "Augustin", style: .boy, origin: "French", meaning: "Venerable, stately, and majestic", pronunciation: "oh-goos-TAN", vibe: ["French", "Literary"], popularity: 58),
        .init(name: "Baptiste", style: .boy, origin: "French", meaning: "One who brings renewal and peace", pronunciation: "bah-TEEST", vibe: ["French", "Classic"], popularity: 65),
        .init(name: "Camille", style: .unisex, origin: "French", meaning: "Noble attendant of pure heart", pronunciation: "kah-MEEY", vibe: ["French", "Classic"], popularity: 82),
        .init(name: "Céline", style: .girl, origin: "French", meaning: "Heavenly serenity and sky", pronunciation: "say-LEEN", vibe: ["French", "Celestial"], popularity: 61),
        .init(name: "Chloé", style: .girl, origin: "French", meaning: "Young blooming green sprout", pronunciation: "kloh-AY", vibe: ["French", "Bright"], popularity: 87),
        .init(name: "Clément", style: .boy, origin: "French", meaning: "Gentle, merciful, and composed", pronunciation: "klay-MAHN", vibe: ["French", "Gentle"], popularity: 59),
        .init(name: "Étienne", style: .boy, origin: "French", meaning: "Crown of noble achievement", pronunciation: "ay-tee-EN", vibe: ["French", "Literary"], popularity: 52),
        .init(name: "Gabriel", style: .boy, origin: "French", meaning: "God is my steady strength", pronunciation: "gah-bree-EL", vibe: ["French", "Biblical"], popularity: 95),
        .init(name: "Juliette", style: .girl, origin: "French", meaning: "Youthful, gentle, and radiant", pronunciation: "zhoo-lee-ET", vibe: ["French", "Romantic"], popularity: 88),
        .init(name: "Loïc", style: .boy, origin: "Breton", meaning: "Famed and courageous champion", pronunciation: "loh-EEK", vibe: ["French", "Modern"], popularity: 44),
        .init(name: "Louis", style: .boy, origin: "French", meaning: "Famous and revered protector", pronunciation: "loo-EE", vibe: ["French", "Classic"], popularity: 93),
        .init(name: "Lucien", style: .boy, origin: "French", meaning: "Luminous bringer of dawn", pronunciation: "loo-see-AN", vibe: ["French", "Bright"], popularity: 54),
        .init(name: "Manon", style: .girl, origin: "French", meaning: "Beloved star of the sea", pronunciation: "mah-NOHN", vibe: ["French", "Vintage"], popularity: 76),
        .init(name: "Margot", style: .girl, origin: "French", meaning: "Precious and luminous pearl", pronunciation: "mar-GOH", vibe: ["French", "Classic"], popularity: 79),
        .init(name: "Mathilde", style: .girl, origin: "French", meaning: "Mighty and noble in gentle strength", pronunciation: "mah-TEELD", vibe: ["French", "Strong"], popularity: 63),
        .init(name: "Mireille", style: .girl, origin: "Provençal", meaning: "To admire with heartfelt wonder", pronunciation: "mee-RAY", vibe: ["French", "Musical"], popularity: 37),
        .init(name: "Raphaël", style: .boy, origin: "French", meaning: "Healing warmth of God", pronunciation: "rah-fah-EL", vibe: ["French", "Artistic"], popularity: 91),
        .init(name: "Solène", style: .girl, origin: "French", meaning: "Solemn dignity and golden sun", pronunciation: "soh-LEN", vibe: ["French", "Bright"], popularity: 47),
        .init(name: "Théo", style: .boy, origin: "French", meaning: "Divine gift of wonder", pronunciation: "tay-OH", vibe: ["French", "Warm"], popularity: 85),
        // Caribbean & Haitian Collection (50 curated names)
        .init(name: "Altagracia", style: .girl, origin: "Caribbean (Dominican)", meaning: "High grace and protection", pronunciation: "ahl-tah-GRAH-see-ah", vibe: ["Spiritual", "Graceful"], popularity: 63),
        .init(name: "Anacaona", style: .girl, origin: "Caribbean (Taíno)", meaning: "Golden flower", pronunciation: "ah-nah-kah-OH-nah", vibe: ["Mythic", "Nature"], popularity: 46),
        .init(name: "Belizaire", style: .boy, origin: "Caribbean (Haitian)", meaning: "Courageous soldier of grace", pronunciation: "beh-lee-ZAIR", vibe: ["Brave", "Literary"], popularity: 39),
        .init(name: "Brielle", style: .girl, origin: "Caribbean (Barbadian)", meaning: "God is my strength", pronunciation: "bree-EL", vibe: ["Modern", "Graceful"], popularity: 78),
        .init(name: "Cassandra", style: .girl, origin: "Caribbean (Bahamian)", meaning: "Shining upon humanity", pronunciation: "kuh-SAN-druh", vibe: ["Bright", "Classic"], popularity: 71),
        .init(name: "Cedella", style: .girl, origin: "Caribbean (Jamaican)", meaning: "Gentle melody and soul", pronunciation: "seh-DEL-uh", vibe: ["Musical", "Warm"], popularity: 52),
        .init(name: "Dantor", style: .girl, origin: "Caribbean (Haitian)", meaning: "Steadfast fiercely loving protector", pronunciation: "dahn-TOHR", vibe: ["Mythic", "Strong"], popularity: 35),
        .init(name: "Dayana", style: .girl, origin: "Caribbean (Cuban)", meaning: "Luminous and divine", pronunciation: "dah-YAH-nah", vibe: ["Bright", "Romantic"], popularity: 69),
        .init(name: "Dieunor", style: .boy, origin: "Caribbean (Haitian)", meaning: "Honoring God with dignity", pronunciation: "dyuh-NOR", vibe: ["Spiritual", "Rare"], popularity: 38),
        .init(name: "Eliezer", style: .boy, origin: "Caribbean (Puerto Rican)", meaning: "God has helped", pronunciation: "el-ee-EH-zehr", vibe: ["Biblical", "Warm"], popularity: 66),
        .init(name: "Emmanuela", style: .girl, origin: "Caribbean (Haitian)", meaning: "God is with us always", pronunciation: "eh-mahn-WEH-lah", vibe: ["Spiritual", "Graceful"], popularity: 58),
        .init(name: "Evens", style: .boy, origin: "Caribbean (Haitian)", meaning: "Bearer of good tidings", pronunciation: "ee-VENZ", vibe: ["Modern", "Short"], popularity: 44),
        .init(name: "Fabienne", style: .girl, origin: "Caribbean (Haitian)", meaning: "Prosperous grower", pronunciation: "fah-bee-EN", vibe: ["French", "Elegant"], popularity: 48),
        .init(name: "Guarionex", style: .boy, origin: "Caribbean (Taíno)", meaning: "Brave chieftain and protector", pronunciation: "gwah-ree-oh-NEKS", vibe: ["Mythic", "Bold"], popularity: 30),
        .init(name: "Ilouise", style: .girl, origin: "Caribbean (Haitian)", meaning: "Radiant warrior of peace", pronunciation: "ee-loo-EEZ", vibe: ["Rare", "Gentle"], popularity: 33),
        .init(name: "Jean-Luc", style: .boy, origin: "Caribbean (Haitian)", meaning: "God is gracious bringer of light", pronunciation: "zhahn-LOOK", vibe: ["French", "Bright"], popularity: 62),
        .init(name: "Joaquín", style: .boy, origin: "Caribbean (Cuban)", meaning: "Lifted and established", pronunciation: "hwah-KEEN", vibe: ["Classic", "Bold"], popularity: 80),
        .init(name: "Kaiso", style: .unisex, origin: "Caribbean (Trinidadian)", meaning: "Bravo celebration of song", pronunciation: "KYE-soh", vibe: ["Musical", "Bright"], popularity: 41),
        .init(name: "Kevon", style: .boy, origin: "Caribbean (Trinidadian)", meaning: "Beloved and handsome birth", pronunciation: "KEE-vahn", vibe: ["Modern", "Warm"], popularity: 57),
        .init(name: "Koral", style: .girl, origin: "Caribbean", meaning: "Precious jewel of the sea", pronunciation: "kor-AHL", vibe: ["Nature", "Short"], popularity: 61),
        .init(name: "Leandre", style: .boy, origin: "Caribbean (Haitian)", meaning: "Lion of the free spirit", pronunciation: "lay-AHN-druh", vibe: ["French", "Bold"], popularity: 45),
        .init(name: "Louvens", style: .boy, origin: "Caribbean (Haitian)", meaning: "Praiseworthy newborn light", pronunciation: "loo-VENZ", vibe: ["Rare", "Modern"], popularity: 37),
        .init(name: "Lucila", style: .girl, origin: "Caribbean (Dominican)", meaning: "Clear radiant illumination", pronunciation: "loo-SEE-lah", vibe: ["Bright", "Soft"], popularity: 59),
        .init(name: "Mackenzy", style: .unisex, origin: "Caribbean (Haitian)", meaning: "Child of wise council", pronunciation: "mah-KEN-zee", vibe: ["Modern", "Warm"], popularity: 60),
        .init(name: "Marley", style: .unisex, origin: "Caribbean (Jamaican)", meaning: "Pleasant seaside meadow", pronunciation: "MAR-lee", vibe: ["Musical", "Warm"], popularity: 85),
        .init(name: "Maxence", style: .boy, origin: "Caribbean (Haitian)", meaning: "Greatest nobility", pronunciation: "mahk-SAHNS", vibe: ["French", "Rare"], popularity: 42),
        .init(name: "Mayaguez", style: .unisex, origin: "Caribbean (Puerto Rican)", meaning: "Clear waters flowing free", pronunciation: "mah-yah-GWEZ", vibe: ["Nature", "Rare"], popularity: 29),
        .init(name: "Mirlande", style: .girl, origin: "Caribbean (Haitian)", meaning: "Admirable song of peace", pronunciation: "meer-LAHND", vibe: ["French", "Gentle"], popularity: 40),
        .init(name: "Nesta", style: .unisex, origin: "Caribbean (Jamaican)", meaning: "Pure and honest traveler", pronunciation: "NES-tuh", vibe: ["Musical", "Short"], popularity: 54),
        .init(name: "Nixon", style: .boy, origin: "Caribbean (Haitian)", meaning: "Victory of perseverance", pronunciation: "NIK-sun", vibe: ["Modern", "Bold"], popularity: 50),
        .init(name: "Oceana", style: .girl, origin: "Caribbean", meaning: "Daughter of the deep blue ocean", pronunciation: "oh-shee-AH-nah", vibe: ["Nature", "Celestial"], popularity: 67),
        .init(name: "Rohan", style: .boy, origin: "Caribbean (Trinidadian)", meaning: "Ascending on a noble path", pronunciation: "ROH-hahn", vibe: ["Global", "Warm"], popularity: 65),
        .init(name: "Roseline", style: .girl, origin: "Caribbean (Haitian)", meaning: "Tender gentle blooming rose", pronunciation: "rohz-LEEN", vibe: ["Vintage", "Graceful"], popularity: 53),
        .init(name: "Sannite", style: .girl, origin: "Caribbean (Haitian)", meaning: "Honoring Sanité Bélair hero of freedom", pronunciation: "sah-NEET", vibe: ["Brave", "Mythic"], popularity: 34),
        .init(name: "Shomari", style: .boy, origin: "Caribbean (Jamaican)", meaning: "Powerful guardian", pronunciation: "shoh-MAR-ee", vibe: ["Global", "Bold"], popularity: 47),
        .init(name: "Soraia", style: .girl, origin: "Caribbean", meaning: "Jewel of the starry sky", pronunciation: "soh-RYE-ah", vibe: ["Celestial", "Romantic"], popularity: 56),
        .init(name: "Taina", style: .girl, origin: "Caribbean (Taíno)", meaning: "Good noble and gentle people", pronunciation: "tah-EE-nah", vibe: ["Nature", "Gentle"], popularity: 63),
        .init(name: "Thalía", style: .girl, origin: "Caribbean (Cuban)", meaning: "To flourish and blossom", pronunciation: "tah-LEE-ah", vibe: ["Graceful", "Musical"], popularity: 75),
        .init(name: "Toussaint", style: .boy, origin: "Caribbean (Haitian)", meaning: "All Saints hero of liberty", pronunciation: "too-SAHN", vibe: ["Brave", "Literary"], popularity: 46),
        .init(name: "Trevor", style: .boy, origin: "Caribbean (Barbadian)", meaning: "From the great homestead", pronunciation: "TREH-ver", vibe: ["Classic", "Warm"], popularity: 70),
        .init(name: "Valentin", style: .boy, origin: "Caribbean (Haitian)", meaning: "Strong healthy and loving", pronunciation: "vah-lahn-TAN", vibe: ["French", "Classic"], popularity: 55),
        .init(name: "Windward", style: .unisex, origin: "Caribbean", meaning: "Toward the fresh ocean breeze", pronunciation: "WIND-werd", vibe: ["Nature", "Rare"], popularity: 24),
        .init(name: "Woodley", style: .boy, origin: "Caribbean (Haitian)", meaning: "Meadow in the forest", pronunciation: "WOOD-lee", vibe: ["Nature", "Modern"], popularity: 43),
        .init(name: "Wyclef", style: .boy, origin: "Caribbean (Haitian)", meaning: "Dweller at the wide cliff", pronunciation: "WYE-klef", vibe: ["Musical", "Modern"], popularity: 49),
        .init(name: "Xaymaca", style: .unisex, origin: "Caribbean (Taíno)", meaning: "Land of wood and water", pronunciation: "zay-MAH-kah", vibe: ["Nature", "Mythic"], popularity: 31),
        .init(name: "Yanique", style: .girl, origin: "Caribbean (Jamaican)", meaning: "God is especially gracious", pronunciation: "yah-NEEK", vibe: ["Modern", "Graceful"], popularity: 51),
        .init(name: "Yolette", style: .girl, origin: "Caribbean (Haitian)", meaning: "Violet flower of modest grace", pronunciation: "yoh-LET", vibe: ["French", "Soft"], popularity: 38),
        .init(name: "Yovens", style: .boy, origin: "Caribbean (Haitian)", meaning: "Youthful vibrant morning", pronunciation: "yoh-VENZ", vibe: ["Modern", "Rare"], popularity: 36),
        .init(name: "Zaïre", style: .unisex, origin: "Caribbean (Haitian)", meaning: "River that swallows all rivers", pronunciation: "zah-EER", vibe: ["Global", "Nature"], popularity: 44),
        .init(name: "Zulma", style: .girl, origin: "Caribbean (Cuban)", meaning: "Peaceful calm waters", pronunciation: "ZOOL-mah", vibe: ["Soft", "Peaceful"], popularity: 42)
    ]

    static var origins: [String] { Array(Set(all.map(\.origin))).sorted() }

    static func fullName(for name: BabyName, middleName: String = "", familyName: String = "") -> String {
        let first = name.name.trimmingCharacters(in: .whitespacesAndNewlines)
        let middle = middleName.trimmingCharacters(in: .whitespacesAndNewlines)
        let surname = familyName.trimmingCharacters(in: .whitespacesAndNewlines)
        var parts = [first]
        if !middle.isEmpty { parts.append(middle) }
        if !surname.isEmpty { parts.append(surname) }
        return parts.joined(separator: " ")
    }

    static func initials(for name: BabyName, middleName: String = "", familyName: String = "") -> String {
        fullName(for: name, middleName: middleName, familyName: familyName)
            .split(separator: " ")
            .compactMap(\.first)
            .map(String.init)
            .joined()
            .uppercased()
    }

    static func flowDescription(for name: BabyName, middleName: String = "", familyName: String = "") -> String {
        let middle = middleName.trimmingCharacters(in: .whitespacesAndNewlines)
        let surname = familyName.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !middle.isEmpty || !surname.isEmpty else {
            return "Add a middle or family name to hear the complete rhythm."
        }
        let firstLength = name.name.count
        let totalTrailingLength = (middle + surname).filter(\.isLetter).count
        if abs(firstLength - totalTrailingLength) <= 2 { return "Balanced, even rhythm" }
        return firstLength < totalTrailingLength ? "Crisp first name, flowing finish" : "Expressive first name, concise finish"
    }

    static func search(_ query: String, style: NameStyle?, origin: String?, vibes: Set<String>) -> [BabyName] {
        let needle = query.trimmingCharacters(in: .whitespacesAndNewlines).lowercased()
        return all.filter { item in
            let searchable = ([item.name, item.origin, item.meaning] + item.vibe).joined(separator: " ").lowercased()
            return (needle.isEmpty || searchable.contains(needle))
                && (style == nil || item.style == style)
                && (origin == nil || item.origin == origin)
                && (vibes.isEmpty || !Set(item.vibe).isDisjoint(with: vibes))
        }
    }

    static func recommendations(vibes: Set<String>, favorites: Set<String>) -> [BabyName] {
        all.sorted { lhs, rhs in
            score(lhs, vibes: vibes, favorites: favorites) > score(rhs, vibes: vibes, favorites: favorites)
        }
    }

    static func twinPairs(from names: [BabyName]) -> [TwinPair] {
        guard names.count > 1 else { return [] }
        var pairs: [TwinPair] = []
        for firstIndex in names.indices {
            for secondIndex in names.indices where secondIndex > firstIndex {
                let first = names[firstIndex], second = names[secondIndex]
                let sharedVibe = !Set(first.vibe).isDisjoint(with: second.vibe)
                let balancedLength = abs(first.name.count - second.name.count) <= 2
                if sharedVibe || balancedLength { pairs.append(.init(first: first, second: second)) }
            }
        }
        return Array(pairs.prefix(6))
    }

    private static func score(_ item: BabyName, vibes: Set<String>, favorites: Set<String>) -> Int {
        let vibeScore = Set(item.vibe).intersection(vibes).count * 30
        let favoriteOrigins = Set(all.filter { favorites.contains($0.id) }.map(\.origin))
        return vibeScore + (favoriteOrigins.contains(item.origin) ? 18 : 0) + item.popularity / 5
    }
}
