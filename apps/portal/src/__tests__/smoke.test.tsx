import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import Home from "@/app/page";

afterEach(() => {
  cleanup();
});

describe("smoke", () => {
  it("renders the home page", () => {
    render(<Home />);

    expect(screen.getByRole("main")).toBeDefined();
    expect(screen.getByRole("heading", { level: 1 })).toBeDefined();
  });
});
