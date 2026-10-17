import SwiftUI

struct FamilyView: View {
    @EnvironmentObject private var store: HealthStore
    @State private var showingAddMemberSheet = false
    @State private var showingAddRoutineSheet = false
    @State private var memberToEdit: FamilyMember? = nil
    @State private var showingDeleteConfirmationAlert = false

    var body: some View {
        HealthScreen(title: "Family") {
            // Profile switcher header
            HealthPanel {
                HStack {
                    HealthEyebrow(text: "Personal & Household Profiles")
                    Spacer()
                    Button {
                        store.reopenOnboarding()
                    } label: {
                        Text("Setup Wizard")
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .background(Color.healthPanelSoft, in: Capsule())
                            .foregroundStyle(.white)
                    }
                    Button {
                        showingAddMemberSheet = true
                    } label: {
                        Label("Add Profile", systemImage: "person.badge.plus")
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .background(Color.healthTeal, in: Capsule())
                            .foregroundStyle(.black)
                    }
                }
                Text("Track care, routines, and health history separately for each person or keep it solo.")
                    .font(.caption)
                    .foregroundStyle(.secondary)

                FamilySwitcher()
            }

            // Member Cards with Edit/Delete
            ForEach(store.members) { member in
                HealthPanel {
                    HStack(spacing: 12) {
                        Circle()
                            .fill(member.accent.color)
                            .frame(width: 44, height: 44)
                            .overlay(
                                Text(String(member.name.prefix(1)))
                                    .font(.headline.weight(.black))
                                    .foregroundStyle(.white)
                            )

                        VStack(alignment: .leading, spacing: 2) {
                            HStack {
                                Text(member.name)
                                    .font(.headline.weight(.black))
                                    .foregroundStyle(.white)
                                if store.selectedMemberID == member.id {
                                    Text("Active")
                                        .font(.caption2.weight(.bold))
                                        .padding(.horizontal, 6)
                                        .padding(.vertical, 2)
                                        .background(Color.healthTeal.opacity(0.2), in: Capsule())
                                        .foregroundStyle(Color.healthTeal)
                                }
                            }
                            Text("\(member.relationship) · \(member.ageSummary)")
                                .font(.caption)
                                .foregroundStyle(.secondary)
                        }

                        Spacer()

                        VStack(alignment: .trailing, spacing: 6) {
                            Text("\(store.entries.filter { $0.memberID == member.id }.count) logs")
                                .font(.caption.weight(.bold))
                                .foregroundStyle(Color.healthTeal)

                            HStack(spacing: 8) {
                                Button {
                                    memberToEdit = member
                                } label: {
                                    Image(systemName: "pencil")
                                        .font(.caption)
                                        .foregroundStyle(.secondary)
                                }

                                if store.members.count > 1 {
                                    Button {
                                        store.deleteMember(id: member.id)
                                    } label: {
                                        Image(systemName: "trash")
                                            .font(.caption)
                                            .foregroundStyle(Color.healthRose)
                                    }
                                }
                            }
                        }
                    }
                }
            }

            // Routine Builder for Selected Member
            HealthPanel {
                HStack {
                    VStack(alignment: .leading, spacing: 2) {
                        HealthEyebrow(text: "Routine Builder")
                        Text("\(store.selectedMember.name)'s Reminders")
                            .font(.headline.weight(.bold))
                            .foregroundStyle(.white)
                    }
                    Spacer()
                    Button {
                        showingAddRoutineSheet = true
                    } label: {
                        Label("Add Routine", systemImage: "plus")
                            .font(.caption.weight(.bold))
                            .padding(.horizontal, 10)
                            .padding(.vertical, 6)
                            .background(Color.healthPanelSoft, in: RoundedRectangle(cornerRadius: 6))
                            .foregroundStyle(Color.healthGold)
                    }
                }

                if store.selectedDayRoutineItems.isEmpty {
                    Text("No routines scheduled. Add daily medications, hydration reminders, or teeth brushing.")
                        .font(.caption)
                        .foregroundStyle(.secondary)
                } else {
                    ForEach(store.selectedDayRoutineItems) { routine in
                        HStack {
                            Image(systemName: routine.category.systemImage)
                                .foregroundStyle(routine.category.color)
                            VStack(alignment: .leading, spacing: 2) {
                                Text(routine.title)
                                    .font(.subheadline.weight(.semibold))
                                    .foregroundStyle(.white)
                                Text(routine.dueTime)
                                    .font(.caption2)
                                    .foregroundStyle(.secondary)
                            }
                            Spacer()
                            Button {
                                store.deleteRoutine(id: routine.id)
                            } label: {
                                Image(systemName: "xmark.circle")
                                    .font(.caption)
                                    .foregroundStyle(.secondary)
                            }
                        }
                        .padding(.vertical, 4)
                    }
                }
            }

            // Data Portability / Export & Privacy Deletion
            HealthPanel {
                HealthEyebrow(text: "Data Portability & Privacy")
                Text("Your health logs, check-ins, and family profiles are saved privately on this device.")
                    .font(.caption)
                    .foregroundStyle(.secondary)

                ShareLink(item: store.exportJSON()) {
                    Label("Export Health JSON Backup", systemImage: "square.and.arrow.up")
                        .font(.subheadline.weight(.bold))
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 8)
                }
                .buttonStyle(.bordered)
                .tint(Color.healthTeal)

                Button(role: .destructive) {
                    showingDeleteConfirmationAlert = true
                } label: {
                    Label("Delete All Health Data", systemImage: "trash.fill")
                        .font(.subheadline.weight(.semibold))
                        .frame(maxWidth: .infinity)
                        .padding(.vertical, 8)
                }
                .buttonStyle(.bordered)
                .tint(Color.healthRose)
            }
        }
        .confirmationDialog(
            "Permanently Delete Health Data?",
            isPresented: $showingDeleteConfirmationAlert,
            titleVisibility: .visible
        ) {
            Button("Delete Everything", role: .destructive) {
                store.deleteAllHealthData()
            }
            Button("Cancel", role: .cancel) {}
        } message: {
            Text("This will immediately erase all profiles, logs, check-ins, and daily routines from this device. This cannot be undone.")
        }
        .sheet(isPresented: $showingAddMemberSheet) {
            AddMemberSheet()
        }
        .sheet(item: $memberToEdit) { member in
            EditMemberSheet(member: member)
        }
        .sheet(isPresented: $showingAddRoutineSheet) {
            AddRoutineSheet()
        }
    }
}

// Add Member Sheet
struct AddMemberSheet: View {
    @Environment(\.dismiss) private var dismiss
    @EnvironmentObject private var store: HealthStore
    @State private var name = ""
    @State private var relationship = "Self"
    @State private var ageSummary = "Adult"
    @State private var accent: HealthAccent = .teal

    var body: some View {
        NavigationStack {
            Form {
                Section("Profile Info") {
                    TextField("Name", text: $name)
                    TextField("Relationship (e.g. Self, Child, Parent, Partner)", text: $relationship)
                    TextField("Age summary (e.g. 32 years, Adult, 7 years)", text: $ageSummary)
                }

                Section("Theme Accent") {
                    Picker("Accent Color", selection: $accent) {
                        ForEach(HealthAccent.allCases) { acc in
                            Text(acc.rawValue.capitalized).tag(acc)
                        }
                    }
                }
            }
            .navigationTitle("New Profile")
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") { dismiss() }
                }
                ToolbarItem(placement: .confirmationAction) {
                    Button("Add") {
                        if !name.trimmingCharacters(in: .whitespaces).isEmpty {
                            store.addMember(name: name, relationship: relationship, ageSummary: ageSummary, accent: accent)
                            dismiss()
                        }
                    }
                }
            }
        }
    }
}

// Edit Member Sheet
struct EditMemberSheet: View {
    let member: FamilyMember
    @Environment(\.dismiss) private var dismiss
    @EnvironmentObject private var store: HealthStore
    @State private var name: String = ""
    @State private var relationship: String = ""
    @State private var ageSummary: String = ""
    @State private var accent: HealthAccent = .teal

    init(member: FamilyMember) {
        self.member = member
        _name = State(initialValue: member.name)
        _relationship = State(initialValue: member.relationship)
        _ageSummary = State(initialValue: member.ageSummary)
        _accent = State(initialValue: member.accent)
    }

    var body: some View {
        NavigationStack {
            Form {
                Section("Profile Info") {
                    TextField("Name", text: $name)
                    TextField("Relationship", text: $relationship)
                    TextField("Age summary", text: $ageSummary)
                }

                Section("Theme Accent") {
                    Picker("Accent Color", selection: $accent) {
                        ForEach(HealthAccent.allCases) { acc in
                            Text(acc.rawValue.capitalized).tag(acc)
                        }
                    }
                }
            }
            .navigationTitle("Edit Profile")
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") { dismiss() }
                }
                ToolbarItem(placement: .confirmationAction) {
                    Button("Save") {
                        store.updateMember(id: member.id, name: name, relationship: relationship, ageSummary: ageSummary, accent: accent)
                        dismiss()
                    }
                }
            }
        }
    }
}

// Add Routine Sheet
struct AddRoutineSheet: View {
    @Environment(\.dismiss) private var dismiss
    @EnvironmentObject private var store: HealthStore
    @State private var title = ""
    @State private var category: HealthCategory = .medication
    @State private var dueTime = "9:00 AM"

    var body: some View {
        NavigationStack {
            Form {
                Section("Routine Details") {
                    TextField("Title (e.g. Blood pressure pill, Floss, Morning walk)", text: $title)
                    Picker("Category", selection: $category) {
                        ForEach(HealthCategory.allCases) { cat in
                            Text(cat.rawValue).tag(cat)
                        }
                    }
                    TextField("Scheduled Time (e.g. 8:00 AM, Bedtime, 1:00 PM)", text: $dueTime)
                }
            }
            .navigationTitle("New Routine")
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") { dismiss() }
                }
                ToolbarItem(placement: .confirmationAction) {
                    Button("Save") {
                        if !title.trimmingCharacters(in: .whitespaces).isEmpty {
                            store.addRoutine(title: title, category: category, dueTime: dueTime)
                            dismiss()
                        }
                    }
                }
            }
        }
    }
}
