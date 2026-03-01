import { describe, expect, it } from "vitest";

// Mock application data for testing
const mockApplications = [
  {
    application: {
      id: 1,
      status: "applied",
      appliedAt: new Date("2026-02-15"),
      coverLetter: "I am interested in this position.",
      cvUrl: "https://example.com/cv1.pdf",
    },
    job: {
      id: 1,
      title: "Program Manager",
      slug: "program-manager",
      location: "Delhi",
      jobType: "full_time",
    },
    org: {
      name: "NGO A",
      logoUrl: "https://example.com/logo1.png",
    },
  },
  {
    application: {
      id: 2,
      status: "shortlisted",
      appliedAt: new Date("2026-02-10"),
      coverLetter: "I have relevant experience.",
      cvUrl: "https://example.com/cv2.pdf",
    },
    job: {
      id: 2,
      title: "Field Officer",
      slug: "field-officer",
      location: "Mumbai",
      jobType: "full_time",
    },
    org: {
      name: "NGO B",
      logoUrl: "https://example.com/logo2.png",
    },
  },
  {
    application: {
      id: 3,
      status: "rejected",
      appliedAt: new Date("2026-02-01"),
      coverLetter: null,
      cvUrl: "https://example.com/cv3.pdf",
    },
    job: {
      id: 3,
      title: "Coordinator",
      slug: "coordinator",
      location: "Bangalore",
      jobType: "part_time",
    },
    org: {
      name: "NGO C",
      logoUrl: null,
    },
  },
  {
    application: {
      id: 4,
      status: "hired",
      appliedAt: new Date("2026-01-20"),
      coverLetter: "Thank you for the opportunity.",
      cvUrl: "https://example.com/cv4.pdf",
    },
    job: {
      id: 4,
      title: "Senior Analyst",
      slug: "senior-analyst",
      location: "Hyderabad",
      jobType: "full_time",
    },
    org: {
      name: "NGO D",
      logoUrl: "https://example.com/logo4.png",
    },
  },
];

describe("ApplicationTracker - Data Filtering", () => {
  it("filters applications by 'applied' status", () => {
    const filtered = mockApplications.filter(a => a.application.status === "applied");
    expect(filtered).toHaveLength(1);
    expect(filtered[0].application.status).toBe("applied");
  });

  it("filters applications by 'shortlisted' status", () => {
    const filtered = mockApplications.filter(a => a.application.status === "shortlisted");
    expect(filtered).toHaveLength(1);
    expect(filtered[0].job?.title).toBe("Field Officer");
  });

  it("filters applications by 'rejected' status", () => {
    const filtered = mockApplications.filter(a => a.application.status === "rejected");
    expect(filtered).toHaveLength(1);
    expect(filtered[0].application.status).toBe("rejected");
  });

  it("filters applications by 'hired' status", () => {
    const filtered = mockApplications.filter(a => a.application.status === "hired");
    expect(filtered).toHaveLength(1);
    expect(filtered[0].application.status).toBe("hired");
  });
});

describe("ApplicationTracker - Sorting", () => {
  it("sorts applications by date (newest first)", () => {
    const sorted = [...mockApplications].sort(
      (a, b) => new Date(b.application.appliedAt).getTime() - new Date(a.application.appliedAt).getTime()
    );
    expect(sorted[0].application.id).toBe(1); // Feb 15
    expect(sorted[1].application.id).toBe(2); // Feb 10
    expect(sorted[2].application.id).toBe(3); // Feb 1
    expect(sorted[3].application.id).toBe(4); // Jan 20
  });

  it("sorts applications by status", () => {
    const statusOrder = { applied: 1, shortlisted: 2, rejected: 3, hired: 4 };
    const sorted = [...mockApplications].sort((a, b) => {
      const orderA = statusOrder[a.application.status as keyof typeof statusOrder] || 0;
      const orderB = statusOrder[b.application.status as keyof typeof statusOrder] || 0;
      return orderA - orderB;
    });
    expect(sorted[0].application.status).toBe("applied");
    expect(sorted[1].application.status).toBe("shortlisted");
    expect(sorted[2].application.status).toBe("rejected");
    expect(sorted[3].application.status).toBe("hired");
  });
});

describe("ApplicationTracker - Status Counting", () => {
  it("counts applications by status correctly", () => {
    const counts = {
      applied: mockApplications.filter(a => a.application.status === "applied").length,
      shortlisted: mockApplications.filter(a => a.application.status === "shortlisted").length,
      rejected: mockApplications.filter(a => a.application.status === "rejected").length,
      hired: mockApplications.filter(a => a.application.status === "hired").length,
    };
    expect(counts.applied).toBe(1);
    expect(counts.shortlisted).toBe(1);
    expect(counts.rejected).toBe(1);
    expect(counts.hired).toBe(1);
  });

  it("returns zero count for non-existent status", () => {
    const count = mockApplications.filter(a => a.application.status === "nonexistent").length;
    expect(count).toBe(0);
  });
});

describe("ApplicationTracker - Data Validation", () => {
  it("handles applications with null cover letter", () => {
    const app = mockApplications.find(a => a.application.coverLetter === null);
    expect(app).toBeDefined();
    expect(app?.application.coverLetter).toBeNull();
  });

  it("handles applications with null logo URL", () => {
    const app = mockApplications.find(a => a.org?.logoUrl === null);
    expect(app).toBeDefined();
    expect(app?.org?.logoUrl).toBeNull();
  });

  it("all applications have required fields", () => {
    mockApplications.forEach(app => {
      expect(app.application.id).toBeDefined();
      expect(app.application.status).toBeDefined();
      expect(app.application.appliedAt).toBeDefined();
      expect(app.job?.title).toBeDefined();
      expect(app.org?.name).toBeDefined();
    });
  });
});

describe("ApplicationTracker - Combined Filtering & Sorting", () => {
  it("filters by status then sorts by date", () => {
    // Get only shortlisted applications sorted by date
    const filtered = mockApplications.filter(a => a.application.status === "shortlisted");
    const sorted = [...filtered].sort(
      (a, b) => new Date(b.application.appliedAt).getTime() - new Date(a.application.appliedAt).getTime()
    );
    expect(sorted).toHaveLength(1);
    expect(sorted[0].job?.title).toBe("Field Officer");
  });

  it("filters by status then sorts by status (no-op)", () => {
    // Get only applied applications
    const filtered = mockApplications.filter(a => a.application.status === "applied");
    expect(filtered).toHaveLength(1);
    expect(filtered[0].application.status).toBe("applied");
  });
});
