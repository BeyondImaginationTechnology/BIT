import Foundation

enum BeyondTrack: String, CaseIterable, Identifiable {
    case calculus = "Calculus"
    case math = "Pre-Calc 12"
    case coding = "CS & Discrete"
    case stats = "Stats"
    case ai = "AI Tutor"

    var id: String { rawValue }

    var symbol: String {
        switch self {
        case .calculus: "function"
        case .math: "character.book.closed"
        case .coding: "chevron.left.forwardslash.chevron.right"
        case .stats: "chart.line.uptrend.xyaxis"
        case .ai: "brain.head.profile"
        }
    }

    var accentName: String {
        switch self {
        case .calculus: "mathBlue"
        case .math: "mathBlue"
        case .coding: "mathGreen"
        case .stats: "mathGold"
        case .ai: "mathPurple"
        }
    }
}

struct MathLesson: Identifiable, Hashable {
    let id: Int
    let title: String
    let focus: String
    let teaching: String
    let example: String
    let game: MathGame
}

struct MathGame: Hashable {
    let question: String
    let choices: [String]
    let answer: String
}

struct LearningCourse: Identifiable, Hashable {
    let id: String
    let title: String
    let subtitle: String
    let track: BeyondTrack
    let progress: Double
    let reward: Int
    let lessons: [MathLesson]
}

struct ScannerStep: Identifiable, Hashable {
    let id: Int
    let title: String
    let expression: String
}

struct Achievement: Identifiable, Hashable {
    let id: String
    let title: String
    let detail: String
    let symbol: String
    let reward: Int
}

enum BeyondMathContent {
    static let calculusLessons: [MathLesson] = [
        .init(id: 1, title: "Limits & Convergence", focus: "Calculus I", teaching: "A limit evaluates the height f(x) approaches as x nears c. It governs asymptotic complexity and derivatives.", example: "lim(x->2) (x^2 - 4)/(x - 2) = 4.", game: .init(question: "lim(x->2) (x^2 - 4)/(x - 2) = ?", choices: ["4", "0", "Undefined"], answer: "4")),
        .init(id: 2, title: "Instantaneous Tangent", focus: "Derivatives", teaching: "The derivative is the limit of the difference quotient as step h shrinks to zero, giving instantaneous rate of change.", example: "f(x) = x^2 has f'(x) = 2x.", game: .init(question: "What is f'(1) for f(x) = x^2?", choices: ["2", "1", "0"], answer: "2")),
        .init(id: 3, title: "The Power Rule", focus: "Rules", teaching: "d/dx [x^n] = n * x^(n - 1) for all real exponents n.", example: "d/dx [3x^4] = 12x^3.", game: .init(question: "d/dx [5x^3 - 4x^2 + 7]?", choices: ["15x^2 - 8x", "15x^3 - 8x", "5x^2 - 4"], answer: "15x^2 - 8x")),
        .init(id: 4, title: "Chain Rule & Backprop", focus: "Compositions", teaching: "When functions are composed, d/dx [f(g(x))] = f'(g(x)) * g'(x). This is the exact engine behind neural net backpropagation.", example: "d/dx [(3x^2 - 5)^4] = 24x(3x^2 - 5)^3.", game: .init(question: "Derivative of (2x + 1)^3?", choices: ["6(2x + 1)^2", "3(2x + 1)^2", "6x"], answer: "6(2x + 1)^2"))
    ]

    static let discreteLessons: [MathLesson] = [
        .init(id: 31, title: "Propositional Logic", focus: "Discrete Math", teaching: "Boolean statements evaluate to True or False. Implication P -> Q is false only when P is True and Q is False.", example: "If P = True and Q = False, P AND Q is False.", game: .init(question: "When is P -> Q False?", choices: ["P=T, Q=F", "P=F, Q=T", "P=F, Q=F"], answer: "P=T, Q=F")),
        .init(id: 32, title: "Mathematical Induction", focus: "Proof Techniques", teaching: "Induction proves a property for all integers n >= 1: prove base case P(1), then prove P(k) -> P(k+1).", example: "Sum of 1..n = n(n+1)/2.", game: .init(question: "First step in induction?", choices: ["Base case P(1)", "Guess answer", "Assume false"], answer: "Base case P(1)"))
    ]

    static let algebraLessons: [MathLesson] = [
        .init(id: 41, title: "Difference Quotients", focus: "Pre-Calc 12", teaching: "Expand and simplify [f(x+h) - f(x)]/h. The denominator h must cancel out.", example: "For 3x^2: 6x + 3h.", game: .init(question: "Simplify [f(x+h)-f(x)]/h for 3x^2:", choices: ["6x + 3h", "3x + h", "6x"], answer: "6x + 3h")),
        .init(id: 42, title: "Unit Circle Radians", focus: "Trigonometry", teaching: "Radians relate arc length to radius. A full circle is 2*pi radians.", example: "cos(pi/3) = 1/2, sin(pi/3) = sqrt(3)/2.", game: .init(question: "Exact value of cos(pi)?", choices: ["-1", "0", "1"], answer: "-1"))
    ]

    static let codingLessons: [MathLesson] = [
        .init(id: 11, title: "Variables in Python", focus: "Python Basics", teaching: "A variable stores a value so your program can reuse it and change it later.", example: "score = 2450 stores the learner's Bits total.", game: .init(question: "Which line stores a value?", choices: ["bits = 2450", "print()", "if bits"], answer: "bits = 2450")),
        .init(id: 12, title: "Loops Build Fluency", focus: "Iteration", teaching: "Loops repeat a block of code. They are perfect for practice generators and simulations.", example: "for problem in challenge: solve(problem)", game: .init(question: "What does a loop do?", choices: ["Repeats work", "Deletes code", "Changes colors"], answer: "Repeats work"))
    ]

    static let statsLessons: [MathLesson] = [
        .init(id: 21, title: "Read a Trend", focus: "Statistics", teaching: "A trend shows the direction data is moving over time.", example: "If quiz scores rise each week, the trend is improving.", game: .init(question: "Scores 60, 70, 84 show a trend that is…", choices: ["Rising", "Falling", "Flat"], answer: "Rising"))
    ]

    static let courses: [LearningCourse] = [
        .init(id: "calculus-core", title: "Calculus I (MATH 121)", subtitle: "Limits, derivatives, tangent lines & backprop", track: .calculus, progress: 0.0, reward: 50, lessons: calculusLessons),
        .init(id: "discrete-math", title: "Discrete Math (MATH 123)", subtitle: "Logic, induction proofs & graph structures", track: .coding, progress: 0.0, reward: 40, lessons: discreteLessons),
        .init(id: "precalc-12", title: "Pre-Calculus 12 & MPT", subtitle: "VIU & BC CS University Admittance Track", track: .math, progress: 0.0, reward: 35, lessons: algebraLessons),
        .init(id: "ai-study-skills", title: "AI Tutor & CS Math", subtitle: "Ask better questions & debug algorithms", track: .ai, progress: 0.0, reward: 40, lessons: calculusLessons)
    ]

    static let scannerSteps: [ScannerStep] = [
        .init(id: 1, title: "Subtract 5 from both sides", expression: "2x + 5 - 5 = 15 - 5"),
        .init(id: 2, title: "Simplify", expression: "2x = 10"),
        .init(id: 3, title: "Divide both sides by 2", expression: "x = 5")
    ]

    static let achievements: [Achievement] = [
        .init(id: "first-scan", title: "First Scan", detail: "Solve one scanned problem", symbol: "camera.viewfinder", reward: 10),
        .init(id: "algebra-run", title: "Algebra Run", detail: "Finish four equation lessons", symbol: "function", reward: 50),
        .init(id: "builder", title: "Builder", detail: "Complete a coding mini-project", symbol: "hammer.fill", reward: 100),
        .init(id: "explain-back", title: "Explain Back", detail: "Teach a concept in your own words", symbol: "text.bubble.fill", reward: 25)
    ]
}

@MainActor
final class LearningProgress: ObservableObject {
    @Published private(set) var completed: Set<Int>
    @Published private(set) var bits: Int
    @Published private(set) var xp: Int
    private let key = "beyondMath.completed.numberSense"
    private let bitsKey = "beyondMath.bits"
    private let xpKey = "beyondMath.xp"

    var level: Int {
        max(1, xp / 500 + 1)
    }

    var levelTitle: String {
        switch level {
        case 1: "Apprentice"
        case 2: "Scholar"
        case 3: "Problem Solver"
        case 4: "Analyst"
        default: "Explorer"
        }
    }

    init() {
        completed = Set(UserDefaults.standard.array(forKey: key) as? [Int] ?? [])
        bits = UserDefaults.standard.object(forKey: bitsKey) as? Int ?? 0
        xp = UserDefaults.standard.object(forKey: xpKey) as? Int ?? 0
    }

    func complete(_ lesson: Int) {
        let inserted = completed.insert(lesson).inserted
        UserDefaults.standard.set(Array(completed), forKey: key)
        if inserted {
            bits += 25
            xp += 250
            UserDefaults.standard.set(bits, forKey: bitsKey)
            UserDefaults.standard.set(xp, forKey: xpKey)
        }
    }

    func resetProgress() {
        completed.removeAll()
        bits = 0
        xp = 0
        UserDefaults.standard.removeObject(forKey: key)
        UserDefaults.standard.removeObject(forKey: bitsKey)
        UserDefaults.standard.removeObject(forKey: xpKey)
    }
}
