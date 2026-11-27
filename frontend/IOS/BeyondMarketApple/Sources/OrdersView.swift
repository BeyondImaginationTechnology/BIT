import SwiftUI

public struct OrdersView: View {
    @EnvironmentObject private var store: MarketStore

    public init() {}

    public var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 16) {
                    if store.orders.isEmpty {
                        emptyOrdersState
                    } else {
                        ForEach(store.orders) { order in
                            orderCard(order)
                        }
                    }
                }
                .padding(.horizontal, 18)
                .padding(.top, 14)
            }
            .background(Color(red: 0.04, green: 0.05, blue: 0.08).ignoresSafeArea())
            .navigationTitle("My Orders")
            .navigationBarTitleDisplayMode(.inline)
        }
    }

    private var emptyOrdersState: some View {
        VStack(spacing: 16) {
            Image(systemName: "bag")
                .font(.system(size: 44))
                .foregroundStyle(.secondary)
                .padding(.top, 40)

            VStack(spacing: 4) {
                Text("No Orders Yet")
                    .font(.system(size: 18, weight: .black))
                    .foregroundStyle(.white)

                Text("Your BIT Atom Hoodie orders and bit$ redemptions will appear here with live fulfillment tracking.")
                    .font(.system(size: 13))
                    .foregroundStyle(.secondary)
                    .multilineTextAlignment(.center)
            }
            .padding(.horizontal, 20)
        }
        .frame(maxWidth: .infinity)
        .padding(.vertical, 40)
    }

    private func orderCard(_ order: MarketOrder) -> some View {
        VStack(spacing: 14) {
            HStack {
                VStack(alignment: .leading, spacing: 2) {
                    Text(order.orderNumber)
                        .font(.system(size: 11, weight: .black))
                        .foregroundStyle(Color.cyan)

                    Text(order.placedAt, style: .date)
                        .font(.system(size: 11))
                        .foregroundStyle(.secondary)
                }

                Spacer()

                Text(order.status.uppercased())
                    .font(.system(size: 10, weight: .black))
                    .padding(.horizontal, 10)
                    .padding(.vertical, 4)
                    .background(
                        order.status.lowercased() == "processing"
                        ? Color.purple.opacity(0.18)
                        : Color.green.opacity(0.18),
                        in: Capsule()
                    )
                    .foregroundStyle(
                        order.status.lowercased() == "processing"
                        ? Color.purple
                        : Color.green
                    )
            }

            Divider().background(Color.white.opacity(0.08))

            HStack(spacing: 14) {
                ZStack {
                    RoundedRectangle(cornerRadius: 12)
                        .fill(Color.white.opacity(0.05))
                        .frame(width: 48, height: 48)

                    AtomLogoView(size: 26)
                }

                VStack(alignment: .leading, spacing: 3) {
                    Text(order.title)
                        .font(.system(size: 14, weight: .bold))
                        .foregroundStyle(.white)

                    Text(order.variantDescription)
                        .font(.system(size: 12))
                        .foregroundStyle(.secondary)
                }

                Spacer()

                VStack(alignment: .trailing, spacing: 2) {
                    if order.amountCash > 0 {
                        Text("$\(Int(order.amountCash))")
                            .font(.system(size: 15, weight: .black))
                            .foregroundStyle(.white)
                    } else {
                        Text("\(order.amountBits) bit$")
                            .font(.system(size: 14, weight: .black))
                            .foregroundStyle(Color.purple)
                    }
                    Text(order.paymentMethod)
                        .font(.system(size: 10))
                        .foregroundStyle(.secondary)
                }
            }

            HStack {
                Label("Carbon-neutral shipping", systemImage: "leaf.fill")
                    .font(.system(size: 10, weight: .semibold))
                    .foregroundStyle(Color.green)

                Spacer()

                Text("Tracking assigned upon dispatch")
                    .font(.system(size: 10))
                    .foregroundStyle(.secondary)
            }
            .padding(.top, 4)
        }
        .padding(18)
        .background(
            RoundedRectangle(cornerRadius: 20)
                .fill(Color(red: 0.08, green: 0.10, blue: 0.16))
                .overlay(RoundedRectangle(cornerRadius: 20).stroke(Color.white.opacity(0.08), lineWidth: 1))
        )
    }
}
