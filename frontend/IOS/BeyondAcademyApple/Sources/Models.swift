import Foundation
import SwiftUI

public struct PathwayCourse: Identifiable, Hashable {
    public let id: String
    public let slug: String
    public let title: String
    public let shortTitle: String
    public let icon: String
    public let accentHex: String
    public let description: String
    public let skills: [String]
    public let lessons: [PathwayLesson]
    public let questions: [PathwayQuestion]

    public var accentColor: Color {
        Color(hex: accentHex)
    }

    public static func == (lhs: PathwayCourse, rhs: PathwayCourse) -> Bool {
        lhs.slug == rhs.slug
    }

    public func hash(into hasher: inout Hasher) {
        hasher.combine(slug)
    }
}

public struct PathwayLesson: Identifiable, Hashable {
    public var id: Int { number }
    public let number: Int
    public let title: String
    public let summary: String
    public let duration: String
    public let objectives: [String]
    public let sections: [LessonSection]
    public let exampleTitle: String?
    public let exampleSteps: [String]
    public let checkQuestion: String?
    public let checkOptions: [String]
    public let checkAnswer: String?
    public let checkExplanation: String?
}

public struct LessonSection: Identifiable, Hashable {
    public var id: String { title }
    public let title: String
    public let body: String
}

public struct PathwayQuestion: Identifiable, Hashable {
    public var id: String { question }
    public let question: String
    public let options: [String]
    public let answer: String
}

public struct SubjectCampus: Identifiable, Hashable {
    public let id: String
    public let title: String
    public let subtitle: String
    public let icon: String
    public let path: String
    public let accentHex: String
    public let category: String

    public var accentColor: Color {
        Color(hex: accentHex)
    }

    public var webURL: URL {
        URL(string: "https://beyondimagination.co.technology/\(path.trimmingCharacters(in: CharacterSet(charactersIn: "/")))/")
            ?? URL(string: "https://beyondimagination.co.technology/academy/")!
    }
}

public struct IssuedCertificate: Identifiable, Codable, Hashable {
    public var id: String { credentialId }
    public let credentialId: String
    public let courseSlug: String
    public let courseTitle: String
    public let learnerName: String
    public let score: Int
    public let totalQuestions: Int
    public let issuedAt: Date
    public let verified: Bool
}

public struct BeyondBadge: Identifiable, Hashable {
    public let id: String
    public let title: String
    public let icon: String
    public let description: String
    public var earned: Bool
}

// Color Hex Extension
extension Color {
    init(hex: String) {
        let hex = hex.trimmingCharacters(in: CharacterSet.alphanumerics.inverted)
        var int: UInt64 = 0
        Scanner(string: hex).scanHexInt64(&int)
        let a, r, g, b: UInt64
        switch hex.count {
        case 3: // RGB (12-bit)
            (a, r, g, b) = (255, (int >> 8) * 17, (int >> 4 & 0xF) * 17, (int & 0xF) * 17)
        case 6: // RGB (24-bit)
            (a, r, g, b) = (255, int >> 16, int >> 8 & 0xFF, int & 0xFF)
        case 8: // ARGB (32-bit)
            (a, r, g, b) = (int >> 24, int >> 16 & 0xFF, int >> 8 & 0xFF, int & 0xFF)
        default:
            (a, r, g, b) = (255, 255, 191, 50)
        }
        self.init(
            .sRGB,
            red: Double(r) / 255,
            green: Double(g) / 255,
            blue:  Double(b) / 255,
            opacity: Double(a) / 255
        )
    }
}

// Academy Data Catalog
public enum AcademyCatalog {
    public static let campuses: [SubjectCampus] = [
        SubjectCampus(
            id: "math",
            title: "Beyond Math Academy",
            subtitle: "Calculus I/II, Discrete Math, Linear Algebra & BC Entrance (MPT)",
            icon: "function",
            path: "beyond-math/academy.php",
            accentHex: "#0ea5ff",
            category: "Mathematics & CS"
        ),
        SubjectCampus(
            id: "code",
            title: "Beyond Coding School",
            subtitle: "Web Architecture, Rust Desktop Apps, Game Engines & Jaguar AI",
            icon: "chevron.left.forwardslash.chevron.right",
            path: "coding-school/",
            accentHex: "#448cff",
            category: "Software Engineering"
        ),
        SubjectCampus(
            id: "french",
            title: "Beyond French Academy",
            subtitle: "Daily Audio Lessons, 4-Language Guides & Conversation Challenges",
            icon: "character.book.closed.fill",
            path: "beyond-french/academy.php",
            accentHex: "#3b82f6",
            category: "Language Fluency"
        ),
        SubjectCampus(
            id: "space",
            title: "Beyond Space Academy",
            subtitle: "50 Narrated Astronomy Lessons, Orbital Mission Labs & Exams",
            icon: "globe.americas.fill",
            path: "beyond-space/academy.php",
            accentHex: "#8b5cf6",
            category: "Astrophysics & Space"
        ),
        SubjectCampus(
            id: "ancient",
            title: "Beyond Ancient Academy",
            subtitle: "Archaeology, Nile & Mediterranean Civilizations & Artifact Labs",
            icon: "building.columns.fill",
            path: "beyond-ancient/academy.php",
            accentHex: "#d97706",
            category: "World Antiquity"
        ),
        SubjectCampus(
            id: "scripture",
            title: "DailyBreath Scripture Academy",
            subtitle: "Multi-Tradition Wisdom Pathways (Tanakh, Bible & Quran Reflective Checks)",
            icon: "book.fill",
            path: "dailybreath/academy.php",
            accentHex: "#10b981",
            category: "Theology & Reflection"
        )
    ]

    public static let courses: [PathwayCourse] = [
        PathwayCourse(
            id: "essential-math",
            slug: "essential-math",
            title: "Essential Math",
            shortTitle: "Math",
            icon: "∑",
            accentHex: "#51db78",
            description: "Build confidence with numbers, fractions, percentages, measurement, and everyday problem solving.",
            skills: ["Numeracy", "Fractions & Percentages", "Measurement", "Applied Problem Solving"],
            lessons: [
                PathwayLesson(
                    number: 1,
                    title: "Numbers in daily life",
                    summary: "Read, compare, round, and estimate numbers used in prices, schedules, quantities, and measurements.",
                    duration: "12 min",
                    objectives: ["Identify place value", "Round for quick mental estimates", "Compare values across contexts"],
                    sections: [
                        LessonSection(title: "Place values give numbers meaning", body: "Digits change meaning depending on where they sit relative to the decimal point. Understanding place value lets you estimate totals and spot errors quickly."),
                        LessonSection(title: "Rounding makes estimation practical", body: "When making daily decisions, exact numbers can slow you down. Rounding to the nearest ten or hundred helps you check reasonableness before you calculate.")
                    ],
                    exampleTitle: "Price rounding example",
                    exampleSteps: ["A purchase costs $18.75 and $31.40.", "Round $18.75 to $19 and $31.40 to $31.", "Estimated sum: $50. Actual sum: $50.15."],
                    checkQuestion: "What is 74 rounded to the nearest ten?",
                    checkOptions: ["70", "75", "80", "100"],
                    checkAnswer: "70",
                    checkExplanation: "The units digit 4 is less than 5, so 74 rounds down to 70."
                ),
                PathwayLesson(
                    number: 2,
                    title: "Operations with confidence",
                    summary: "Choose and apply addition, subtraction, multiplication, and division to solve practical problems.",
                    duration: "15 min",
                    objectives: ["Select the correct operation", "Break down multi-step calculations", "Check inverse operations"],
                    sections: [
                        LessonSection(title: "Operations mirror daily actions", body: "Addition combines amounts. Subtraction finds differences or leftovers. Multiplication scales identical groups. Division shares or partitions."),
                        LessonSection(title: "Order of operations keeps answers consistent", body: "Multiplication and division precede addition and subtraction unless parentheses group the operations differently.")
                    ],
                    exampleTitle: "Group purchasing example",
                    exampleSteps: ["4 boxes of supplies cost $12 each.", "A $5 discount coupon is applied to the total.", "Calculate 4 × $12 = $48, then $48 - $5 = $43."],
                    checkQuestion: "What is 15 + 3 × 4?",
                    checkOptions: ["72", "27", "60", "32"],
                    checkAnswer: "27",
                    checkExplanation: "Multiply first: 3 × 4 = 12. Then add: 15 + 12 = 27."
                ),
                PathwayLesson(
                    number: 3,
                    title: "Fractions, decimals, and percentages",
                    summary: "Convert between common forms and use them for discounts, portions, and rates.",
                    duration: "16 min",
                    objectives: ["Convert fractions to decimals", "Calculate percentage discounts", "Recognize equivalent ratios"],
                    sections: [
                        LessonSection(title: "Three representations of the same amount", body: "1/4, 0.25, and 25% represent the exact same proportion. Switching fluently between them is the core of practical financial and scientific numeracy.")
                    ],
                    exampleTitle: "Discount calculation",
                    exampleSteps: ["An item costs $80 with a 25% discount.", "25% equals 1/4.", "1/4 of $80 is $20 discount.", "Final price: $80 - $20 = $60."],
                    checkQuestion: "What is 20% of 90?",
                    checkOptions: ["18", "20", "22", "45"],
                    checkAnswer: "18",
                    checkExplanation: "10% of 90 is 9, so 20% is 9 × 2 = 18."
                ),
                PathwayLesson(
                    number: 4,
                    title: "Measurement and geometry",
                    summary: "Work with length, area, perimeter, volume, time, and unit conversions.",
                    duration: "18 min",
                    objectives: ["Differentiate perimeter and area", "Calculate rectangular dimensions", "Convert standard units"],
                    sections: [
                        LessonSection(title: "Perimeter outlines; area covers", body: "Perimeter measures linear boundary distance around a space. Area measures two-dimensional surface coverage in square units.")
                    ],
                    exampleTitle: "Room flooring example",
                    exampleSteps: ["A room is 6m long and 4m wide.", "Perimeter = 2 × (6 + 4) = 20 meters.", "Floor area = 6 × 4 = 24 square meters."],
                    checkQuestion: "What is the area of a rectangle with length 7 and width 3?",
                    checkOptions: ["10", "20", "21", "24"],
                    checkAnswer: "21",
                    checkExplanation: "Area = length × width = 7 × 3 = 21 square units."
                ),
                PathwayLesson(
                    number: 5,
                    title: "Applied problem solving",
                    summary: "Break multi-step situations into known facts, a strategy, a calculation, and a reasonableness check.",
                    duration: "20 min",
                    objectives: ["Decompose complex problems", "Identify extraneous information", "Validate solution plausibility"],
                    sections: [
                        LessonSection(title: "The four-step decomposition method", body: "1. Identify the question and known facts. 2. Choose mathematical models. 3. Carry out the calculation. 4. Check if the answer makes real-world sense.")
                    ],
                    exampleTitle: "Project planning budget",
                    exampleSteps: ["Budget is $500 for a team of 4.", "Equipment costs $320.", "Remaining $180 divided by 4 = $45 per member."],
                    checkQuestion: "Which step should you perform first in a word problem?",
                    checkOptions: ["Multiply every number", "Guess an estimate", "Identify known facts and the core question", "Ignore the units"],
                    checkAnswer: "Identify known facts and the core question",
                    checkExplanation: "Decomposition starts with clarifying the goal and separating known quantities from noise."
                )
            ],
            questions: [
                PathwayQuestion(question: "What is 25% of 80?", options: ["10", "20", "25", "40"], answer: "20"),
                PathwayQuestion(question: "Which decimal equals 3/4?", options: ["0.25", "0.5", "0.75", "1.25"], answer: "0.75"),
                PathwayQuestion(question: "A $60 item is discounted by 10%. What is the sale price?", options: ["$50", "$54", "$56", "$59"], answer: "$54"),
                PathwayQuestion(question: "What is the perimeter of a rectangle measuring 5 by 3?", options: ["8", "15", "16", "30"], answer: "16"),
                PathwayQuestion(question: "Which is the best first step in solving a word problem?", options: ["Guess", "Identify known facts and the question", "Round every number", "Multiply everything"], answer: "Identify known facts and the question")
            ]
        ),
        PathwayCourse(
            id: "web-development-foundations",
            slug: "web-development-foundations",
            title: "Web Development Foundations",
            shortTitle: "Coding",
            icon: "</>",
            accentHex: "#448cff",
            description: "Create accessible web pages with HTML, CSS, JavaScript, responsive layouts, and safe development habits.",
            skills: ["Semantic HTML5", "Responsive CSS & Flexbox", "JavaScript Fundamentals", "Accessibility & Security"],
            lessons: [
                PathwayLesson(
                    number: 1,
                    title: "How the web works",
                    summary: "Follow a request from URL to server response and learn how HTML, CSS, and JavaScript work together.",
                    duration: "15 min",
                    objectives: ["Trace a client-server round trip", "Differentiate the three core browser languages", "Use developer tools safely"],
                    sections: [
                        LessonSection(title: "HTTP Request Round Trip", body: "When you enter a URL, the client DNS resolves the host IP, establishes a TLS connection, and sends an HTTP GET request. The server returns status codes: 200 OK, 404 Not Found, or 500 Server Error."),
                        LessonSection(title: "Roles of the Three Layers", body: "HTML delivers structured semantic meaning. CSS governs responsive visual presentation. JavaScript enables dynamic runtime interaction.")
                    ],
                    exampleTitle: "Page request cycle",
                    exampleSteps: ["Browser requests https://beyondimagination.co.technology/academy/", "Server responds with 200 OK and HTML document.", "Browser requests linked CSS stylesheets and scripts.", "DOM tree is constructed and rendered."],
                    checkQuestion: "If a stylesheet returns a 404 status code, what happens?",
                    checkOptions: ["HTML renders without intended styling", "The browser crashes", "The server shuts down", "JavaScript replaces the CSS"],
                    checkAnswer: "HTML renders without intended styling",
                    checkExplanation: "The HTML document still renders, but missing CSS cannot apply its styling rules."
                ),
                PathwayLesson(
                    number: 2,
                    title: "Semantic HTML and accessible forms",
                    summary: "Build a meaningful document outline with landmarks, headings, links, buttons, and properly labelled inputs.",
                    duration: "18 min",
                    objectives: ["Choose semantic elements over generic divs", "Build accessible form controls", "Ensure WCAG compliant headings"],
                    sections: [
                        LessonSection(title: "Landmarks and Screen Readers", body: "Elements like <header>, <nav>, <main>, <article>, and <footer> allow assistive technologies to navigate documents directly without parsing visual layout hints.")
                    ],
                    exampleTitle: "Semantic document skeleton",
                    exampleSteps: ["Use <main> for unique page content.", "Nest <section> with descriptive headings.", "Always associate <label for='id'> with form inputs."],
                    checkQuestion: "Which HTML element provides the correct landmark for primary site navigation?",
                    checkOptions: ["<div>", "<nav>", "<span>", "<menu-bar>"],
                    checkAnswer: "<nav>",
                    checkExplanation: "The <nav> element designates a major navigational landmark in the HTML accessibility tree."
                ),
                PathwayLesson(
                    number: 3,
                    title: "Modern CSS layout: Flexbox and Grid",
                    summary: "Create fluid, responsive multi-column layouts that adapt seamlessly from mobile screens to desktop monitors.",
                    duration: "20 min",
                    objectives: ["Master Flexbox one-dimensional alignment", "Use CSS Grid two-dimensional matrices", "Write mobile-first media queries"],
                    sections: [
                        LessonSection(title: "Flexbox vs Grid", body: "Use Flexbox for one-dimensional linear distributions (navbars, card rails). Use CSS Grid for complex two-dimensional dashboards and card galleries.")
                    ],
                    exampleTitle: "Responsive card grid",
                    exampleSteps: ["display: grid;", "grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));", "gap: 16px;"],
                    checkQuestion: "Which CSS property enables a one-dimensional row or column layout?",
                    checkOptions: ["display: flex", "display: table", "float: left", "position: absolute"],
                    checkAnswer: "display: flex",
                    checkExplanation: "Flexbox provides one-dimensional axis distribution along the main or cross axis."
                ),
                PathwayLesson(
                    number: 4,
                    title: "JavaScript events and DOM interaction",
                    summary: "Handle user input, manipulate page elements dynamically, and write resilient asynchronous fetch handlers.",
                    duration: "22 min",
                    objectives: ["Attach event listeners", "Update DOM text and attributes", "Handle promises with async/await"],
                    sections: [
                        LessonSection(title: "Event-driven architecture", body: "Modern web apps listen for browser events (click, submit, keydown) and mutate the document object model reactively.")
                    ],
                    exampleTitle: "Safe button click handler",
                    exampleSteps: ["const btn = document.querySelector('#cta');", "btn.addEventListener('click', (e) => { ... });"],
                    checkQuestion: "Which method is the standard way to listen for user interactions on an element?",
                    checkOptions: ["addEventListener", "attachAction", "listenEvent", "bindOnClick"],
                    checkAnswer: "addEventListener",
                    checkExplanation: "addEventListener registers an event handler function on the EventTarget."
                ),
                PathwayLesson(
                    number: 5,
                    title: "Safe developer habits and deployment",
                    summary: "Understand browser security boundaries, sanitize user input, and publish production-grade web applications.",
                    duration: "20 min",
                    objectives: ["Prevent Cross-Site Scripting (XSS)", "Configure HTTPS and Content Security Policy", "Deploy verified builds"],
                    sections: [
                        LessonSection(title: "Zero-Trust Web Security", body: "Never trust client-supplied data. Escape dynamic strings, use parameterized server queries, and never commit API secret keys into client code.")
                    ],
                    exampleTitle: "Sanitizing dynamic output",
                    exampleSteps: ["Escape user input before rendering.", "Enforce HTTPS with valid TLS certificates.", "Set Strict-Transport-Security headers."],
                    checkQuestion: "Why should API secret keys never be placed in client-side JavaScript?",
                    checkOptions: ["Client code is visible to anyone inspecting the browser", "JavaScript cannot read strings", "Browsers automatically delete secrets", "Secret keys slow down network requests"],
                    checkAnswer: "Client code is visible to anyone inspecting the browser",
                    checkExplanation: "Any resource delivered to a browser can be inspected via DevTools and network captures."
                )
            ],
            questions: [
                PathwayQuestion(question: "Which HTML element should wrap the primary unique content of a page?", options: ["<aside>", "<main>", "<section>", "<div>"], answer: "<main>"),
                PathwayQuestion(question: "Which HTTP status code indicates a successful request?", options: ["200", "301", "404", "500"], answer: "200"),
                PathwayQuestion(question: "Which CSS property defines space between grid rows and columns?", options: ["margin-split", "gap", "grid-space", "cell-padding"], answer: "gap"),
                PathwayQuestion(question: "How do you select an element by its ID '#submit' in JavaScript?", options: ["document.getElementById('submit')", "document.findId('#submit')", "document.select('#submit')", "window.fetchElement('submit')"], answer: "document.getElementById('submit')"),
                PathwayQuestion(question: "What is the primary benefit of semantic HTML?", options: ["Improves accessibility, SEO and document clarity", "Speeds up CPU clock rate", "Eliminates the need for CSS", "Enforces dark mode"], answer: "Improves accessibility, SEO and document clarity")
            ]
        ),
        PathwayCourse(
            id: "personal-finance-foundations",
            slug: "personal-finance-foundations",
            title: "Personal Finance Foundations",
            shortTitle: "Finance",
            icon: "$",
            accentHex: "#ffbf32",
            description: "Practical personal finance: needs vs. wants budgeting, compound savings, interest calculation, debt management, and fraud protection.",
            skills: ["Cash Flow & Budgeting", "Compound Interest", "Debt Minimization", "Financial Fraud Defense"],
            lessons: [
                PathwayLesson(
                    number: 1,
                    title: "Cash flow: Income, needs, and wants",
                    summary: "Track income streams, categorize essential vs. discretionary expenses, and construct a realistic monthly cash flow plan.",
                    duration: "14 min",
                    objectives: ["Distinguish fixed and variable expenses", "Apply the 50/30/20 framework", "Build an emergency buffer"],
                    sections: [
                        LessonSection(title: "The 50/30/20 Rule", body: "Allocate 50% of after-tax income to fundamental needs (housing, groceries, utilities), 30% to wants, and 20% to savings or debt retirement.")
                    ],
                    exampleTitle: "Monthly cash flow example",
                    exampleSteps: ["Take-home income: $3,000/mo.", "Needs: $1,500 (50%).", "Wants: $900 (30%).", "Savings buffer: $600 (20%)."],
                    checkQuestion: "Under the 50/30/20 budgeting rule, what percentage is recommended for essential needs?",
                    checkOptions: ["20%", "30%", "50%", "70%"],
                    checkAnswer: "50%",
                    checkExplanation: "50% is allocated to essential living necessities like housing, healthcare, and food."
                ),
                PathwayLesson(
                    number: 2,
                    title: "Compound growth and interest",
                    summary: "Discover how compound growth accelerates wealth over time and how loan interest multiplies borrowing costs.",
                    duration: "16 min",
                    objectives: ["Calculate simple vs compound returns", "Understand the Rule of 72", "Evaluate annual percentage rates (APR)"],
                    sections: [
                        LessonSection(title: "The Mechanics of Compounding", body: "Compounding means earning interest on both the initial principal and on previously accumulated interest over recurring cycles.")
                    ],
                    exampleTitle: "Rule of 72 estimation",
                    exampleSteps: ["Divide 72 by annual return rate.", "At 8% annual return: 72 / 8 = 9 years to double principal."],
                    checkQuestion: "Using the Rule of 72, approximately how many years does it take an investment to double at a 6% annual return?",
                    checkOptions: ["6 years", "12 years", "18 years", "24 years"],
                    checkAnswer: "12 years",
                    checkExplanation: "72 divided by 6 = 12 years."
                ),
                PathwayLesson(
                    number: 3,
                    title: "Smart debt and credit management",
                    summary: "Learn how credit scores work, compare avalanche vs snowball debt repayment, and avoid high-interest traps.",
                    duration: "18 min",
                    objectives: ["Analyze credit utilization ratios", "Implement the debt avalanche strategy", "Avoid predatory short-term loans"],
                    sections: [
                        LessonSection(title: "Avalanche vs Snowball", body: "The Avalanche method prioritizes debts with the highest interest rates first to minimize lifetime financial cost. The Snowball method pays smallest balances first for psychological momentum.")
                    ],
                    exampleTitle: "Avalanche debt reduction",
                    exampleSteps: ["List debts by interest rate.", "Pay minimums on all accounts.", "Allocate all extra funds to the highest APR loan."],
                    checkQuestion: "Which debt repayment strategy minimizes the total interest paid over time?",
                    checkOptions: ["Avalanche method", "Snowball method", "Random distribution", "Only paying minimum balances"],
                    checkAnswer: "Avalanche method",
                    checkExplanation: "Paying highest-interest debt first mathematically minimizes accumulated interest."
                ),
                PathwayLesson(
                    number: 4,
                    title: "Emergency funds and risk shielding",
                    summary: "Protect your balance sheet with liquid reserves, insurance coverage, and diversification.",
                    duration: "15 min",
                    objectives: ["Determine 3-6 month reserve targets", "Select high-yield liquid storage", "Mitigate unforeseen financial shocks"],
                    sections: [
                        LessonSection(title: "The Financial Safety Net", body: "An emergency reserve prevents you from borrowing at high interest rates during unexpected health, auto, or employment shocks.")
                    ],
                    exampleTitle: "Safety net sizing",
                    exampleSteps: ["Essential living cost: $2,000/mo.", "Target 3-month reserve: $6,000.", "Target 6-month reserve: $12,000."],
                    checkQuestion: "How many months of essential living expenses are typically recommended for an emergency fund?",
                    checkOptions: ["1-2 weeks", "1 month", "3-6 months", "5 years"],
                    checkAnswer: "3-6 months",
                    checkExplanation: "Financial standards recommend 3 to 6 months of living expenses stored in liquid accounts."
                ),
                PathwayLesson(
                    number: 5,
                    title: "Identity protection and scam defense",
                    summary: "Guard your accounts against phishing, identity theft, credit bureau breaches, and investment frauds.",
                    duration: "18 min",
                    objectives: ["Detect phishing indicators", "Utilize multi-factor authentication", "Monitor credit reports annually"],
                    sections: [
                        LessonSection(title: "Guarding Your Financial Identity", body: "Never disclose verification codes, review bank statements regularly, and freeze credit files when not applying for loans.")
                    ],
                    exampleTitle: "Phishing defense checklist",
                    exampleSteps: ["Verify sender email domain.", "Never click urgent credential-reset links.", "Authenticate directly through the official app."],
                    checkQuestion: "If a caller claims to be your bank and asks for a one-time SMS verification code, what should you do?",
                    checkOptions: ["Provide the code immediately", "Hang up and call the bank directly using the number on your card", "Share your full password instead", "Forward the code to friends"],
                    checkAnswer: "Hang up and call the bank directly using the number on your card",
                    checkExplanation: "Banks never ask for one-time verification codes over unsolicited phone calls."
                )
            ],
            questions: [
                PathwayQuestion(question: "What does the 50/30/20 rule allocate 20% of income toward?", options: ["Entertainment", "Savings and debt retirement", "Dining out", "Luxury purchases"], answer: "Savings and debt retirement"),
                PathwayQuestion(question: "What is compound interest?", options: ["Interest calculated only once", "Interest earned on principal plus previously accumulated interest", "A fee paid to open a bank account", "Government tax on savings"], answer: "Interest earned on principal plus previously accumulated interest"),
                PathwayQuestion(question: "Which debt payment method targets the highest interest rate first?", options: ["Debt Snowball", "Debt Avalanche", "Minimum Rotation", "Equal Split"], answer: "Debt Avalanche"),
                PathwayQuestion(question: "Where should an emergency reserve fund be held?", options: ["In volatile high-risk assets", "In a liquid, insured high-yield savings account", "In illiquid real estate", "In cash stored under a mattress"], answer: "In a liquid, insured high-yield savings account"),
                PathwayQuestion(question: "What is the safest way to prevent unauthorized loans opened in your name?", options: ["Credit bureau security freeze", "Ignoring credit scores", "Throwing away credit cards", "Only using paper checks"], answer: "Credit bureau security freeze")
            ]
        )
    ]
}
