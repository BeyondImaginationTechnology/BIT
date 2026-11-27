import SwiftUI

public struct HoodieShowcaseView: View {
    @EnvironmentObject private var store: MarketStore
    @State private var showingSizeGuide = false
    @Environment(\.openURL) private var openURL

    public init() {}

    public var body: some View {
        NavigationStack {
            ScrollView {
                VStack(spacing: 24) {
                    // Drop Announcement Banner
                    dropBanner

                    // Interactive 3D Visualizer Stage
                    visualizerStage

                    // Angle View Selector
                    angleSelector

                    // Product Details & Pricing
                    productHeader

                    // Colorway Picker
                    colorwayPicker

                    // Size Picker & Size Guide
                    sizePicker

                    // Quantity Stepper & CTAs
                    orderSection

                    // Garment Architectural Specifications
                    specificationsGrid

                    Spacer(minLength: 32)
                }
                .padding(.horizontal, 18)
                .padding(.top, 10)
            }
            .background(Color(red: 0.04, green: 0.05, blue: 0.08).ignoresSafeArea())
            .navigationTitle("Beyond Market")
            .navigationBarTitleDisplayMode(.inline)
            .sheet(isPresented: $showingSizeGuide) {
                SizeGuideView()
            }
            .alert(isPresented: $store.showingAlert) {
                Alert(
                    title: Text("Beyond Market"),
                    message: Text(store.alertMessage ?? ""),
                    dismissButton: .default(Text("OK"))
                )
            }
        }
    }

    private var dropBanner: some View {
        HStack(spacing: 10) {
            Circle()
                .fill(Color.green)
                .frame(width: 8, height: 8)
                .shadow(color: .green, radius: 4)

            Text("FOUNDER EDITION · DROP 01")
                .font(.system(size: 11, weight: .black))
                .tracking(1)
                .foregroundStyle(.white)

            Spacer()

            Text("250 Numbered Units")
                .font(.system(size: 11, weight: .bold))
                .foregroundStyle(.secondary)
        }
        .padding(.horizontal, 16)
        .padding(.vertical, 10)
        .background(
            RoundedRectangle(cornerRadius: 14)
                .fill(Color(red: 0.08, green: 0.10, blue: 0.16))
                .overlay(
                    RoundedRectangle(cornerRadius: 14)
                        .stroke(Color.purple.opacity(0.3), lineWidth: 1)
                )
        )
    }

    private var visualizerStage: some View {
        ZStack {
            RoundedRectangle(cornerRadius: 28)
                .fill(
                    RadialGradient(
                        colors: [Color(red: 0.12, green: 0.16, blue: 0.25), Color(red: 0.05, green: 0.07, blue: 0.11)],
                        center: .center,
                        startRadius: 10,
                        endRadius: 200
                    )
                )
                .overlay(
                    RoundedRectangle(cornerRadius: 28)
                        .stroke(Color.white.opacity(0.1), lineWidth: 1)
                )
                .shadow(color: .black.opacity(0.6), radius: 20, y: 10)

            HoodieCanvasView(
                colorway: store.selectedColorway,
                angle: store.selectedAngle
            )
            .padding(.vertical, 20)
        }
        .frame(height: 380)
    }

    private var angleSelector: some View {
        HStack(spacing: 8) {
            ForEach(HoodieAngle.allCases) { angle in
                Button {
                    withAnimation(.spring(response: 0.3, dampingFraction: 0.7)) {
                        store.selectedAngle = angle
                    }
                } label: {
                    Text(angle.rawValue)
                        .font(.system(size: 12, weight: .bold))
                        .foregroundStyle(store.selectedAngle == angle ? .white : .secondary)
                        .padding(.vertical, 8)
                        .padding(.horizontal, 14)
                        .background(
                            store.selectedAngle == angle
                            ? Color.white.opacity(0.12)
                            : Color.clear,
                            in: Capsule()
                        )
                        .overlay(
                            Capsule().stroke(
                                store.selectedAngle == angle
                                ? Color.cyan.opacity(0.4)
                                : Color.white.opacity(0.06),
                                lineWidth: 1
                            )
                        )
                }
            }
        }
    }

    private var productHeader: some View {
        VStack(alignment: .leading, spacing: 8) {
            Text("THE BIT ATOM HOODIE")
                .font(.system(size: 26, weight: .black))
                .tracking(-0.5)
                .foregroundStyle(.white)

            Text("Architectural drop-shoulder silhouette crafted from 460 GSM organic French terry cotton. Features precision luminous atom crest embroidery and an embedded Beyond ID NFC identity tag.")
                .font(.system(size: 13, weight: .regular))
                .foregroundStyle(Color(white: 0.72))
                .lineSpacing(3)

            HStack(alignment: .firstTextBaseline) {
                Text("$\(Int(store.totalCashPrice))")
                    .font(.system(size: 32, weight: .black))
                    .foregroundStyle(.white)

                Text("or \(store.totalBitsPrice) bit$")
                    .font(.system(size: 14, weight: .bold))
                    .foregroundStyle(Color.purple)

                Spacer()

                VStack(alignment: .trailing, spacing: 2) {
                    Text("Free Express Delivery")
                        .font(.system(size: 11, weight: .bold))
                        .foregroundStyle(.white)
                    Text("USA & Canada")
                        .font(.system(size: 10, weight: .medium))
                        .foregroundStyle(.secondary)
                }
            }
            .padding(.top, 4)
        }
    }

    private var colorwayPicker: some View {
        VStack(alignment: .leading, spacing: 8) {
            HStack {
                Text("COLORWAY")
                    .font(.system(size: 11, weight: .bold))
                    .foregroundStyle(.secondary)
                Text(store.selectedColorway.displayName)
                    .font(.system(size: 12, weight: .black))
                    .foregroundStyle(.cyan)
            }

            HStack(spacing: 12) {
                ForEach(HoodieColorway.allCases) { colorway in
                    Button {
                        withAnimation {
                            store.selectedColorway = colorway
                        }
                    } label: {
                        HStack(spacing: 8) {
                            Circle()
                                .fill(colorway.primaryColor)
                                .frame(width: 16, height: 16)
                                .overlay(Circle().stroke(Color.white.opacity(0.2), lineWidth: 1))

                            Text(colorway.displayName)
                                .font(.system(size: 12, weight: .bold))
                                .foregroundStyle(store.selectedColorway == colorway ? .white : .secondary)
                        }
                        .padding(.vertical, 8)
                        .padding(.horizontal, 12)
                        .background(
                            RoundedRectangle(cornerRadius: 12)
                                .fill(store.selectedColorway == colorway ? Color.white.opacity(0.08) : Color.white.opacity(0.02))
                                .overlay(
                                    RoundedRectangle(cornerRadius: 12)
                                        .stroke(
                                            store.selectedColorway == colorway ? Color.cyan.opacity(0.5) : Color.white.opacity(0.08),
                                            lineWidth: 1
                                        )
                                )
                        )
                    }
                }
            }
        }
    }

    private var sizePicker: some View {
        VStack(alignment: .leading, spacing: 8) {
            HStack {
                Text("SIZE")
                    .font(.system(size: 11, weight: .bold))
                    .foregroundStyle(.secondary)

                Spacer()

                Button {
                    showingSizeGuide = true
                } label: {
                    Text("Size & Fit Guide")
                        .font(.system(size: 11, weight: .bold))
                        .foregroundStyle(.cyan)
                        .underline()
                }
            }

            HStack(spacing: 8) {
                ForEach(HoodieSize.allCases) { size in
                    Button {
                        withAnimation {
                            store.selectedSize = size
                        }
                    } label: {
                        Text(size.rawValue)
                            .font(.system(size: 14, weight: .black))
                            .foregroundStyle(store.selectedSize == size ? Color.black : Color.white)
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, 12)
                            .background(
                                store.selectedSize == size
                                ? Color.white
                                : Color.white.opacity(0.04),
                                in: RoundedRectangle(cornerRadius: 10)
                            )
                            .overlay(
                                RoundedRectangle(cornerRadius: 10)
                                    .stroke(
                                        store.selectedSize == size
                                        ? Color.white
                                        : Color.white.opacity(0.1),
                                        lineWidth: 1
                                    )
                            )
                    }
                }
            }
        }
    }

    private var orderSection: some View {
        VStack(spacing: 12) {
            HStack(spacing: 12) {
                // Quantity Stepper
                HStack(spacing: 14) {
                    Button {
                        store.decrementQuantity()
                    } label: {
                        Image(systemName: "minus")
                            .font(.system(size: 12, weight: .bold))
                            .foregroundStyle(.white)
                            .frame(width: 28, height: 28)
                    }

                    Text("\(store.quantity)")
                        .font(.system(size: 16, weight: .black))
                        .foregroundStyle(.white)

                    Button {
                        store.incrementQuantity()
                    } label: {
                        Image(systemName: "plus")
                            .font(.system(size: 12, weight: .bold))
                            .foregroundStyle(.white)
                            .frame(width: 28, height: 28)
                    }
                }
                .padding(.horizontal, 8)
                .padding(.vertical, 6)
                .background(
                    RoundedRectangle(cornerRadius: 14)
                        .fill(Color.white.opacity(0.04))
                        .overlay(RoundedRectangle(cornerRadius: 14).stroke(Color.white.opacity(0.1), lineWidth: 1))
                )

                // Stripe / Apple Pay Button
                Button {
                    let url = store.generateCheckoutURL(method: "stripe")
                    openURL(url)
                } label: {
                    HStack(spacing: 8) {
                        Image(systemName: "applelogo")
                            .font(.system(size: 15))
                        Text("Pay $\(Int(store.totalCashPrice))")
                            .font(.system(size: 15, weight: .black))
                    }
                    .foregroundStyle(.white)
                    .frame(maxWidth: .infinity)
                    .padding(.vertical, 14)
                    .background(
                        LinearGradient(
                            colors: [Color.cyan, Color.purple, Color.pink],
                            startPoint: .leading,
                            endPoint: .trailing
                        ),
                        in: RoundedRectangle(cornerRadius: 14)
                    )
                    .shadow(color: Color.purple.opacity(0.4), radius: 10, y: 4)
                }
            }

            // bit$ Wallet Direct Redemption Button
            Button {
                _ = store.redeemWithBits()
            } label: {
                HStack(spacing: 8) {
                    Image(systemName: "bolt.fill")
                        .foregroundStyle(Color.yellow)
                    Text("Redeem with bit$ (\(store.totalBitsPrice) bit$)")
                        .font(.system(size: 13, weight: .bold))
                        .foregroundStyle(Color.purple.opacity(0.9))
                }
                .frame(maxWidth: .infinity)
                .padding(.vertical, 12)
                .background(
                    Color.purple.opacity(0.12),
                    in: RoundedRectangle(cornerRadius: 12)
                )
                .overlay(
                    RoundedRectangle(cornerRadius: 12)
                        .stroke(Color.purple.opacity(0.3), lineWidth: 1)
                )
            }
        }
    }

    private var specificationsGrid: some View {
        VStack(alignment: .leading, spacing: 14) {
            Text("MATERIAL SPECIFICATIONS")
                .font(.system(size: 12, weight: .bold))
                .tracking(1)
                .foregroundStyle(.secondary)
                .padding(.top, 10)

            LazyVGrid(columns: [GridItem(.flexible()), GridItem(.flexible())], spacing: 12) {
                specCard(
                    index: "01",
                    title: "460 GSM Terry",
                    desc: "Pre-shrunk organic looped cotton with structural body."
                )
                specCard(
                    index: "02",
                    title: "Luminous Stitch",
                    desc: "Light-reactive iridescent embroidery on left chest."
                )
                specCard(
                    index: "03",
                    title: "Crossover Hood",
                    desc: "Double-ply collar design that frames the neck naturally."
                )
                specCard(
                    index: "04",
                    title: "NFC Identity",
                    desc: "Tap woven hem tag to verify garment authenticity."
                )
            }
        }
    }

    private func specCard(index: String, title: String, desc: String) -> some View {
        VStack(alignment: .leading, spacing: 6) {
            Text(index)
                .font(.system(size: 10, weight: .black))
                .foregroundStyle(Color.cyan)

            Text(title)
                .font(.system(size: 13, weight: .black))
                .foregroundStyle(.white)

            Text(desc)
                .font(.system(size: 11, weight: .regular))
                .foregroundStyle(Color(white: 0.65))
                .lineSpacing(2)
        }
        .padding(14)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(
            RoundedRectangle(cornerRadius: 16)
                .fill(Color.white.opacity(0.03))
                .overlay(RoundedRectangle(cornerRadius: 16).stroke(Color.white.opacity(0.06), lineWidth: 1))
        )
    }
}
